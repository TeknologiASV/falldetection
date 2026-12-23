<?php
date_default_timezone_set('Asia/Kuala_Lumpur');
mysqli_report(MYSQLI_REPORT_OFF);

// Hostinger config sits beside public_html, outside the public web root.
$documentRoot = isset($_SERVER['DOCUMENT_ROOT']) && $_SERVER['DOCUMENT_ROOT'] !== ''
    ? rtrim($_SERVER['DOCUMENT_ROOT'], DIRECTORY_SEPARATOR)
    : dirname(dirname(__DIR__));
$hostingerConfig = dirname($documentRoot) . DIRECTORY_SEPARATOR . 'db_config.php';
$dbConfig = array();

if (is_file($hostingerConfig) && is_readable($hostingerConfig)) {
    $returnedConfig = require $hostingerConfig;
    if (is_array($returnedConfig)) {
        $dbConfig = array_change_key_case($returnedConfig, CASE_UPPER);
    } else {
        $configVars = get_defined_vars();
        $aliases = array(
            'DB_HOST' => array('DB_HOST', 'db_host', 'dbHost', 'servername', 'host'),
            'DB_PORT' => array('DB_PORT', 'db_port', 'dbPort', 'port'),
            'DB_NAME' => array('DB_NAME', 'db_name', 'dbName', 'dbname', 'database'),
            'DB_USER' => array('DB_USER', 'db_user', 'dbUser', 'username', 'user'),
            'DB_PASSWORD' => array('DB_PASSWORD', 'db_password', 'dbPassword', 'dbpass', 'password')
        );
        foreach ($aliases as $key => $names) {
            if (defined($key)) {
                $dbConfig[$key] = constant($key);
                continue;
            }
            foreach ($names as $name) {
                if (array_key_exists($name, $configVars) && $configVars[$name] !== null) {
                    $dbConfig[$key] = $configVars[$name];
                    break;
                }
            }
        }
        unset($configVars, $aliases, $names, $name, $key);
    }
}

// Local XAMPP fallback. Hostinger should use db_config.php above.
$localEnvFile = dirname(__DIR__) . DIRECTORY_SEPARATOR . '.env';
if (is_file($localEnvFile) && is_readable($localEnvFile)) {
    $localConfig = @parse_ini_file($localEnvFile, false, INI_SCANNER_RAW);
    if (is_array($localConfig)) {
        foreach (array_change_key_case($localConfig, CASE_UPPER) as $key => $value) {
            if (!array_key_exists($key, $dbConfig)) {
                $dbConfig[$key] = $value;
            }
        }
    }
    unset($localConfig, $key, $value);
}

$dbHost = isset($dbConfig['DB_HOST']) ? $dbConfig['DB_HOST'] : null;
$dbPort = isset($dbConfig['DB_PORT']) && $dbConfig['DB_PORT'] !== '' ? (int)$dbConfig['DB_PORT'] : 3306;
$dbName = isset($dbConfig['DB_NAME']) ? $dbConfig['DB_NAME'] : null;
$dbUser = isset($dbConfig['DB_USER']) ? $dbConfig['DB_USER'] : null;
$dbPassword = array_key_exists('DB_PASSWORD', $dbConfig) ? (string)$dbConfig['DB_PASSWORD'] : null;

if ($dbHost === null || $dbHost === '' || $dbName === null || $dbName === '' || $dbUser === null || $dbUser === '' || $dbPassword === null) {
    error_log('Database connection configuration is missing.');
    http_response_code(500);
    exit('Database connection is unavailable.');
}

$db = mysqli_init();
if ($db === false || !$db->real_connect($dbHost, $dbUser, $dbPassword, $dbName, $dbPort)) {
    error_log('Database connection failed. Check db_config.php and database availability.');
    http_response_code(500);
    exit('Database connection is unavailable.');
}

if (!$db->set_charset('utf8mb4')) {
    error_log('Database connection could not set the utf8mb4 character set.');
    http_response_code(500);
    exit('Database connection is unavailable.');
}

unset($documentRoot, $hostingerConfig, $dbConfig, $dbHost, $dbPort, $dbName, $dbUser, $dbPassword);
?>
