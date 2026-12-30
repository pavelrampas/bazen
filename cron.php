<?php

// saves current attendance, run by cron every half hour: php /path/to/cron.php

require __DIR__ . '/config.php'; // config file

// command line needs no token, web access only with ?token=..., empty or example token is never accepted
if (isset($_SERVER['REQUEST_METHOD'])) {
	$token = filter_input(INPUT_GET, 'token');
	$tokenConfigured = !in_array($configToken ?? '', ['', 'changeme'], true);

	if (!$tokenConfigured || !is_string($token) || !hash_equals($configToken, $token)) {
		http_response_code(404);
		exit;
	}
}

// command line can have different timezone than web
date_default_timezone_set('Europe/Prague');

if ((int) date('G') > 6 && (int) date('G') < 22) {
	$db = new mysqli($configHost, $configUser, $configPass, $configDb);

	// attendance for the current half hour is already saved, do not download it again
	$result = $db->query("
		SELECT 1 FROM `pool`
		WHERE `datetime` >= DATE_FORMAT(now(), IF(MINUTE(now()) < 30, '%Y-%m-%d %H:00:00', '%Y-%m-%d %H:30:00'))
		LIMIT 1");
	if ($result->num_rows > 0) {
		exit;
	}

	$number = 0;
	$content = @file_get_contents('https://www.szcb.cz/plavecky-stadion/');
	preg_match('/<div class=\"panel-ratio\">(\d+) \/ (\d+)<\/div>/', $content, $data);
	if (isset($data[1])) {
		$number = $data[1];
	}
	$db->query("INSERT INTO `pool` (`number`, `datetime`) VALUES ('" . $number . "', now());");
}
