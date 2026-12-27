<?php
require_once __DIR__ . '/../config/api_config.php';

function api_reply($status, $success, $message, $data = null, $errorCode = null)
{
    http_response_code($status);
    header('Content-Type: application/json; charset=utf-8');
    $body = array('success' => $success, 'message' => $message);
    if ($data !== null) $body['data'] = $data;
    if ($errorCode !== null) $body['error_code'] = $errorCode;
    echo json_encode($body);
    exit;
}

function api_db()
{
    if (!isset($GLOBALS['api_db'])) {
        define('DB_CONNECT_JSON_ERRORS', true);
        require_once dirname(__DIR__, 3) . '/php/db_connect.php';
        $GLOBALS['api_db'] = $db;
    }
    return $GLOBALS['api_db'];
}

function api_json()
{
    $length = isset($_SERVER['CONTENT_LENGTH']) ? (int)$_SERVER['CONTENT_LENGTH'] : 0;
    if ($length > API_MAX_BODY_BYTES) api_reply(413, false, 'Request body is too large.', null, 'PAYLOAD_TOO_LARGE');
    $raw = file_get_contents('php://input');
    $body = json_decode($raw, true);
    if (!is_array($body) || json_last_error() !== JSON_ERROR_NONE) api_reply(400, false, 'A valid JSON object is required.', null, 'INVALID_JSON');
    return $body;
}

function api_datetime($value)
{
    if (!is_string($value) || trim($value) === '') return false;
    try {
        $date = new DateTime($value);
        return $date->setTimezone(new DateTimeZone(API_TIMEZONE))->format('Y-m-d H:i:s');
    } catch (Exception $e) { return false; }
}

function api_require_method($method)
{
    if (strtoupper(isset($_SERVER['REQUEST_METHOD']) ? $_SERVER['REQUEST_METHOD'] : '') !== $method) {
        header('Allow: ' . $method);
        api_reply(405, false, 'Method not allowed.', null, 'METHOD_NOT_ALLOWED');
    }
}

function api_authorization()
{
    if (isset($_SERVER['HTTP_AUTHORIZATION'])) return trim($_SERVER['HTTP_AUTHORIZATION']);
    if (function_exists('getallheaders')) {
        $headers = getallheaders();
        foreach ($headers as $name => $value) if (strtolower($name) === 'authorization') return trim($value);
    }
    return '';
}

function api_require_device_scope($client)
{
    if (empty($client['device_id']) || empty($client['device_name'])) api_reply(403, false, 'This API client is not configured for device ingestion.', null, 'FORBIDDEN');
}
