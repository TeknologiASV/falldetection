<?php
date_default_timezone_set('Asia/Kuala_Lumpur');

mysqli_report(MYSQLI_REPORT_OFF);

$dbHost = getenv('DB_HOST');
$dbPort = getenv('DB_PORT');
$dbName = getenv('DB_NAME');
$dbUser = getenv('DB_USER');
$dbPassword = getenv('DB_PASSWORD');

if ($dbHost === false || $dbName === false || $dbUser === false || $dbPassword === false) {
    error_log('Database connection configuration is missing.');
    http_response_code(500);
    exit('Database connection is unavailable.');
}

if ($dbPort === false || $dbPort === '') {
    $dbPort = '3306';
}

$db = mysqli_init();
if ($db === false || !$db->real_connect($dbHost, $dbUser, $dbPassword, $dbName, (int)$dbPort)) {
    error_log('Database connection failed. Check deployment configuration and database availability.');
    http_response_code(500);
    exit('Database connection is unavailable.');
}

if (!$db->set_charset('utf8mb4')) {
    error_log('Database connection could not set the utf8mb4 character set.');
    http_response_code(500);
    exit('Database connection is unavailable.');
}

unset($dbHost, $dbPort, $dbName, $dbUser, $dbPassword);
?>
