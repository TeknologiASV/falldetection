<?php
/**
 * Shared session, role, and CSRF helpers.
 */

define('AUTH_SESSION_TIMEOUT', 1800);

function auth_start_session()
{
    if (session_status() === PHP_SESSION_ACTIVE) {
        auth_check_session_expiry();
        return;
    }

    $isHttps = isset($_SERVER['HTTPS']) && strtolower((string)$_SERVER['HTTPS']) !== 'off' && $_SERVER['HTTPS'] !== '';
    ini_set('session.use_strict_mode', '1');
    ini_set('session.use_only_cookies', '1');
    ini_set('session.cookie_httponly', '1');
    ini_set('session.cookie_secure', $isHttps ? '1' : '0');
    ini_set('session.gc_maxlifetime', (string)AUTH_SESSION_TIMEOUT);

    if (PHP_VERSION_ID >= 70300) {
        ini_set('session.cookie_samesite', 'Lax');
        session_set_cookie_params(array(
            'lifetime' => 0,
            'path' => '/',
            'domain' => '',
            'secure' => $isHttps,
            'httponly' => true,
            'samesite' => 'Lax'
        ));
    } else {
        session_set_cookie_params(0, '/', '', $isHttps, true);
    }

    session_start();
    auth_check_session_expiry();
}

function auth_check_session_expiry()
{
    if (isset($_SESSION['userID'], $_SESSION['lastActivity']) &&
        (time() - (int)$_SESSION['lastActivity']) > AUTH_SESSION_TIMEOUT) {
        $_SESSION = array();
        if (ini_get('session.use_cookies')) {
            $params = session_get_cookie_params();
            setcookie(session_name(), '', time() - 42000, $params['path'], $params['domain'], $params['secure'], $params['httponly']);
        }
        session_destroy();
        session_id('');
        session_start();
        $_SESSION['authExpired'] = true;
        return;
    }

    if (isset($_SESSION['userID'])) {
        $_SESSION['lastActivity'] = time();
    }
}

function auth_require_login($jsonResponse = false)
{
    auth_start_session();
    if (!isset($_SESSION['userID'])) {
        if ($jsonResponse) {
            http_response_code(401);
            header('Content-Type: application/json; charset=utf-8');
            echo json_encode(array('status' => 'failed', 'message' => 'Authentication required'));
            exit;
        }

        $scriptDirectory = isset($_SERVER['SCRIPT_NAME']) ? dirname(str_replace('\\', '/', $_SERVER['SCRIPT_NAME'])) : '';
        if (basename($scriptDirectory) === 'php') {
            $scriptDirectory = dirname($scriptDirectory);
        }
        $applicationPath = rtrim($scriptDirectory, '/.');
        header('Location: ' . ($applicationPath === '' ? '' : $applicationPath) . '/login.html', true, 302);
        exit;
    }
}

function auth_login_success($userId, $name, $role)
{
    auth_start_session();
    session_regenerate_id(true);
    $role = strtolower(trim((string)$role));
    if ($role === 'normal') {
        $role = 'user';
    } elseif ($role === 'superadmin' || $role === 'super administrator') {
        $role = 'sadmin';
    }
    $_SESSION = array(
        'userID' => (int)$userId,
        'name' => (string)$name,
        'role' => in_array($role, array('sadmin', 'admin', 'user'), true) ? $role : 'user',
        'lastActivity' => time()
    );
}

function auth_require_roles($allowedRoles)
{
    auth_require_login(true);
    if (!in_array(isset($_SESSION['role']) ? $_SESSION['role'] : '', $allowedRoles, true)) {
        http_response_code(403);
        header('Content-Type: text/plain; charset=utf-8');
        exit('Forbidden');
    }
}

function auth_require_role($requiredRole)
{
    auth_require_login(true);
    if (!isset($_SESSION['role']) || $_SESSION['role'] !== $requiredRole) {
        http_response_code(403);
        header('Content-Type: text/plain; charset=utf-8');
        exit('Forbidden');
    }
}

function auth_can_manage_user($actorRole, $targetRole)
{
    return $actorRole === 'sadmin' || ($actorRole === 'admin' && $targetRole === 'user');
}

function auth_logout()
{
    auth_start_session();
    $_SESSION = array();
    if (ini_get('session.use_cookies')) {
        $params = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000, $params['path'], $params['domain'], $params['secure'], $params['httponly']);
    }
    session_destroy();
}

function auth_csrf_token()
{
    auth_start_session();
    if (!isset($_SESSION['csrfToken'])) {
        $_SESSION['csrfToken'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrfToken'];
}

function auth_require_csrf()
{
    auth_start_session();
    $submitted = isset($_SERVER['HTTP_X_CSRF_TOKEN'])
        ? $_SERVER['HTTP_X_CSRF_TOKEN']
        : (isset($_POST['csrf_token']) ? (string)$_POST['csrf_token'] : '');

    if (!isset($_SESSION['csrfToken']) || $submitted === '' || !hash_equals($_SESSION['csrfToken'], $submitted)) {
        http_response_code(403);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode(array('status' => 'failed', 'message' => 'Request validation failed'));
        exit;
    }
}

function auth_password_verify($plainPassword, $storedPassword, $salt, &$legacyPassword)
{
    $passwordInfo = password_get_info($storedPassword);
    if (!empty($passwordInfo['algo'])) {
        $legacyPassword = false;
        return password_verify($plainPassword, $storedPassword);
    }

    $legacyPassword = true;
    return hash_equals((string)$storedPassword, hash('sha512', $plainPassword . $salt));
}

function auth_password_hash($plainPassword)
{
    return password_hash($plainPassword, PASSWORD_DEFAULT);
}

function auth_escape($value)
{
    return htmlspecialchars((string)$value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function auth_is_api_request()
{
    return isset($_SERVER['HTTP_ACCEPT']) && strpos($_SERVER['HTTP_ACCEPT'], 'application/json') !== false;
}
?>
