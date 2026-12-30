<?php

function dayOfWeek(int $dayNumber) {
	switch ($dayNumber) {
		case 1:
			return 'Po';
		case 2:
			return 'Út';
		case 3:
			return 'St';
		case 4:
			return 'Čt';
		case 5:
			return 'Pá';
		case 6:
			return 'So';
		case 7:
			return 'Ne';
		default:
			return '';
	}
}

require 'config.php'; // config file

date_default_timezone_set('Europe/Prague');

// hosting sends all unknown addresses here, only the home page exists
$path = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
if (!in_array($path, ['/', '/index.php'], true)) {
	http_response_code(404);
	header('Cache-Control: no-cache');
	echo '<!DOCTYPE html><html lang="cs"><head><meta charset="utf-8"><title>Stránka nenalezena</title></head>'
		. '<body><p>Stránka nenalezena. <a href="/">Přejít na úvodní stránku</a></p></body></html>';
	exit;
}

// errors (e.g. unavailable database) are logged, visitor gets only a general message
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
set_exception_handler(function (Throwable $e) {
	if (!headers_sent()) {
		http_response_code(503);
		header('Content-Type: text/html; charset=utf-8');
		header('Cache-Control: no-store');
	}
	echo '<!DOCTYPE html><html lang="cs"><head><meta charset="utf-8"><title>Plavecký bazén České Budějovice</title></head>'
		. '<body><p>Data nejsou momentálně dostupná. Zkuste to prosím později.</p></body></html>';
});

// display part ----------------------------------------------------------------
$datetime = new DateTime();
$datetime->modify('-60 day');

$db = new mysqli($configHost, $configUser, $configPass, $configDb);

// table columns, one for every half hour when the attendance is measured
$times = [];
for ($hour = 7; $hour < 22; $hour++) {
	$times[] = sprintf('%02d:00', $hour);
	$times[] = sprintf('%02d:30', $hour);
}

$htmlTimes = '';
foreach ($times as $time) {
	$htmlTimes .= '<th>' . ltrim($time, '0') . '</th>';
}

// average at time for the last 60 days
$resultAvgTime = $db->query("
	SELECT ROUND(AVG(`number`)) as 'average',
		DATE_FORMAT(
			DATE_ADD(
				DATE_FORMAT(datetime, '%Y-%m-%d %H:00:00'),
				INTERVAL IF(MINUTE(datetime) < 30, 0, 30) MINUTE
			),
			'%H:%i'
		) AS 'time'
	FROM `pool`
	WHERE `number` > 0 AND `datetime` > '" . $datetime->format('Y-m-d') . "'
	GROUP BY `time`
	ORDER BY `time`");

$averages = [];
while ($row = $resultAvgTime->fetch_assoc()) {
	$averages[$row['time']] = $row['average'];
}

$htmlAvgTime = '<tr>';
foreach ($times as $time) {
	$htmlAvgTime .= '<td>' . ($averages[$time] ?? '') . '</td>';
}
$htmlAvgTime .= '</tr>';

// all data for the last 60 days
$resultAll = $db->query("SELECT * FROM `pool` WHERE `datetime` > '" . $datetime->format('Y-m-d') . "' ORDER BY `datetime`");

$days = [];
while ($row = $resultAll->fetch_assoc()) {
	$timestamp = strtotime($row['datetime']);
	$time = date('H', $timestamp) . ((int) date('i', $timestamp) < 30 ? ':00' : ':30');
	$days[date('Y-m-d', $timestamp)][$time] = $row['number']; // the last measurement wins
}

$htmlAll = '';
foreach ($days as $date => $numbers) {
	$timestamp = strtotime($date);
	$dayOfWeek = date('N', $timestamp);
	$htmlAll .= '<tr class="day' . $dayOfWeek . '">';
	$htmlAll .= '<td class="grey">' . dayOfWeek((int) $dayOfWeek) . '</td>';
	$htmlAll .= '<td class="grey">' . date('d. m.', $timestamp) . '</td>';
	foreach ($times as $time) {
		$htmlAll .= '<td>' . ($numbers[$time] ?? '') . '</td>';
	}
	$htmlAll .= '</tr>';
}
$htmlAll .= PHP_EOL;

header('Cache-Control: max-age=180');

?>

<!DOCTYPE html>
<html lang="cs">
    <head>
        <meta charset="utf-8">
        <title>Plavecký bazén České Budějovice</title>
        <meta name="author" content="Pavel Rampas">
		<meta name="description" content="Obsazenost plaveckého bazénu České Budějovice.">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <link rel="stylesheet" href="/style.css?v=<?php echo filemtime(__DIR__ . '/style.css') ?>">
        <link rel="icon" href="/favicon.ico" sizes="48x48">
        <link rel="icon" href="/favicon.svg" type="image/svg+xml" sizes="any">
    </head>
    <body>
		<h1>Obsazenost plaveckého bazénu České Budějovice</h1>
		<p><a href="https://www.szcb.cz/plavecky-stadion/">Sportovní zařízení města České Budějovice</a></p>
		<h2>Průměrná návštěvnost v jednotlivé časy za posledních 60 dní</h2>
		<table>
			<thead>
				<tr>
					<?php echo $htmlTimes . PHP_EOL ?>
				</tr>
			</thead>
			<tbody>
				<?php echo $htmlAvgTime ?>
			</tbody>
		</table>
		<h2>Návštěvnost za posledních 60 dní</h2>
		<table>
			<thead>
				<tr>
					<th>Den</th>
					<th>Datum</th>
					<?php echo $htmlTimes . PHP_EOL ?>
				</tr>
			</thead>
			<tbody>
				<?php echo $htmlAll ?>
			</tbody>
		</table>
    </body>
</html>
