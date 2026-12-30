<?php

// saves current attendance, run by cron every half hour: php /path/to/cron.php

require __DIR__ . '/config.php'; // config file

// command line needs no token, web access only with ?token=..., empty or example token is never accepted
if (isset($_SERVER['REQUEST_METHOD'])) {
	header('Cache-Control: no-store');

	$token = filter_input(INPUT_GET, 'token');
	$tokenConfigured = !in_array($configToken ?? '', ['', 'changeme'], true);

	if (!$tokenConfigured || !is_string($token) || !hash_equals($configToken, $token)) {
		http_response_code(404);
		exit;
	}
}

// time of measurement is always local, regardless of server and database settings
date_default_timezone_set('Europe/Prague');
$now = new DateTime();

if ((int) $now->format('G') > 6 && (int) $now->format('G') < 22) {
	$db = new mysqli($configHost, $configUser, $configPass, $configDb);

	// attendance for the current half hour is already saved, do not download it again
	$halfHour = $now->format('Y-m-d H:') . ((int) $now->format('i') < 30 ? '00' : '30') . ':00';
	$result = $db->query("SELECT 1 FROM `pool` WHERE `datetime` >= '" . $halfHour . "' LIMIT 1");
	if ($result->num_rows > 0) {
		exit;
	}

	$number = 0;
	$content = @file_get_contents('https://www.szcb.cz/plavecky-stadion/');
	preg_match('/<div class=\"panel-ratio\">(\d+) \/ (\d+)<\/div>/', $content, $data);
	if (isset($data[1])) {
		$number = $data[1];
	}
	$db->query("INSERT INTO `pool` (`number`, `datetime`) VALUES ('" . $number . "', '" . $now->format('Y-m-d H:i:s') . "');");
}
