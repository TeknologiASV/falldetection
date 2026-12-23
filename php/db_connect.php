<?php
date_default_timezone_set('Asia/Kuala_Lumpur');

mysqli_report(MYSQLI_REPORT_OFF);

// Hostinger: keep db_config.php beside public_html, outside the web root.
// It may return a DB_* array or define common connection variables.
$documentRoot = isset($_SERVER['DOCUMENT_ROOT']) && $_SERVER['DOCUMENT_ROOT'] !== ''
    ? rtrim($_SERVER['DOCUMENT_ROOT'], DIRECTORY_SEPARATOR)
    : dirname(dirname(__DIR__));
$hostingerConfig = dirname($documentRoot) . DIRECTORY_SEPARATOR . 'db_config.php';
if (is_file($hostingerConfig) && is_readable($hostingerConfig)) {
    $returnedConfig = require $hostingerConfig;
    $hostingerValues = is_array($returnedConfig) ? $returnedConfig : array();
    $hostingerValues = array_change_key_case($hostingerValues, CASE_UPPER);
    $hostingerVars = get_defined_vars();
    $hostingerAliases = array(
        'DB_HOST' => array('DB_HOST', 'db_host', 'dbHost', 'servername', 'host'),
        'DB_PORT' => array('DB_PORT', 'db_port', 'dbPort', 'port'),
        'DB_NAME' => array('DB_NAME', 'db_name', 'dbName', 'dbname', 'database'),
        'DB_USER' => array('DB_USER', 'db_user', 'dbUser', 'username', 'user'),
        'DB_PASSWORD' => array('DB_PASSWORD', 'db_password', 'dbPassword', 'dbpass', 'password')
    );
    foreach (array('DB_HOST', 'DB_PORT', 'DB_NAME', 'DB_USER', 'DB_PASSWORD') as $key) {
        if (getenv($key) !== false) {
            continue;
        }
        if (array_key_exists($key, $hostingerValues)) {
            putenv($key . '=' . (string)$hostingerValues[$key]);
            continue;
        }
        if (defined($key)) {
            putenv($key . '=' . (string)constant($key));
            continue;
        }
        foreach ($hostingerAliases[$key] as $alias) {
            if (array_key_exists($alias, $hostingerVars) && $hostingerVars[$alias] !== null) {
                putenv($key . '=' . (string)$hostingerVars[$alias]);
                break;
            }
        }
    }
    unset($returnedConfig, $hostingerValues, $DB_HOST, $DB_PORT, $DB_NAME, $DB_USER, $DB_PASSWORD,
        $db_host, $db_port, $db_name, $db_user, $db_password, $servername, $host, $port, $dbname, $database, $username, $user, $dbpass,
        $hostingerVars, $hostingerAliases, $key, $alias);
}
unset($documentRoot, $hostingerConfig);

// Allow a git-ignored project .env for local XAMPP use. Process variables and
// values loaded from db_config.php take precedence over values from this file.
$localEnvFile = dirname(__DIR__) . DIRECTORY_SEPARATOR . '.env';
if (is_file($localEnvFile) && is_readable($localEnvFile)) {
    $localEnv = @parse_ini_file($localEnvFile, false, INI_SCANNER_RAW);
    if (is_array($localEnv)) {
        foreach (array('DB_HOST', 'DB_PORT', 'DB_NAME', 'DB_USER', 'DB_PASSWORD') as $key) {
            if (getenv($key) === false && array_key_exists($key, $localEnv)) {
                putenv($key . '=' . (string)$localEnv[$key]);
            }
        }
    }
}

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
