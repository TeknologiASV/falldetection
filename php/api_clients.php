<?php
require_once __DIR__ . '/auth.php';
auth_require_role('sadmin');
require_once __DIR__ . '/db_connect.php';
require_once dirname(__DIR__) . '/api/v1/services/ClientProvisioning.php';

function api_clients_reply($ok, $message, $data = null, $code = 200)
{
    http_response_code($code);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode(array('success' => $ok, 'message' => $message, 'data' => $data));
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    $action = isset($_GET['action']) ? (string)$_GET['action'] : 'list';
    if ($action === 'devices') {
        $result = $db->query('SELECT id,device_name FROM devices WHERE is_active=1 ORDER BY device_name');
        if (!$result) api_clients_reply(false, 'Could not load devices.', null, 500);
        $rows = array(); while ($row = $result->fetch_assoc()) $rows[] = $row;
        api_clients_reply(true, '', array('devices' => $rows));
    }
    if ($action === 'detail') {
        $id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
        $stmt = $db->prepare('SELECT c.id,c.client_id,c.client_name,c.device_id,d.device_name,c.status,c.created_at,c.updated_at,c.last_used_at,(SELECT COUNT(*) FROM api_access_tokens t WHERE t.api_client_id=c.id AND t.revoked_at IS NULL AND t.expires_at>NOW()) AS active_tokens,(SELECT COUNT(*) FROM api_access_tokens t WHERE t.api_client_id=c.id AND t.revoked_at IS NOT NULL) AS revoked_tokens FROM api_clients c JOIN devices d ON d.id=c.device_id WHERE c.id=?');
        if (!$stmt) api_clients_reply(false, 'Could not load client details.', null, 500);
        $stmt->bind_param('i', $id); $stmt->execute(); $client = $stmt->get_result()->fetch_assoc(); $stmt->close();
        if (!$client) api_clients_reply(false, 'API client not found.', null, 404);
        api_clients_reply(true, '', $client);
    }
    $query = isset($_GET['q']) ? trim((string)$_GET['q']) : '';
    $status = isset($_GET['status']) ? (string)$_GET['status'] : '';
    if (!in_array($status, array('', 'active', 'disabled'), true) || strlen($query) > 100) api_clients_reply(false, 'Invalid filter.', null, 400);
    $like = '%' . $query . '%';
    if ($status === '') {
        $stmt = $db->prepare('SELECT c.id,c.client_id,c.client_name,c.device_id,d.device_name,c.status,c.created_at,c.last_used_at FROM api_clients c JOIN devices d ON d.id=c.device_id WHERE c.client_id LIKE ? OR c.client_name LIKE ? ORDER BY c.created_at DESC');
        if (!$stmt) api_clients_reply(false, 'Could not load API clients.', null, 500);
        $stmt->bind_param('ss', $like, $like);
    } else {
        $stmt = $db->prepare('SELECT c.id,c.client_id,c.client_name,c.device_id,d.device_name,c.status,c.created_at,c.last_used_at FROM api_clients c JOIN devices d ON d.id=c.device_id WHERE (c.client_id LIKE ? OR c.client_name LIKE ?) AND c.status=? ORDER BY c.created_at DESC');
        if (!$stmt) api_clients_reply(false, 'Could not load API clients.', null, 500);
        $stmt->bind_param('sss', $like, $like, $status);
    }
    if (!$stmt->execute()) { $stmt->close(); api_clients_reply(false, 'Could not load API clients.', null, 500); }
    $result = $stmt->get_result(); $rows = array(); while ($row = $result->fetch_assoc()) $rows[] = $row; $stmt->close();
    api_clients_reply(true, '', array('clients' => $rows));
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') api_clients_reply(false, 'Method not allowed.', null, 405);
auth_require_csrf();
$action = isset($_POST['action']) ? (string)$_POST['action'] : '';
$id = isset($_POST['id']) ? (int)$_POST['id'] : 0;

if ($action === 'create') {
    $name = trim((string)(isset($_POST['client_name']) ? $_POST['client_name'] : ''));
    $deviceId = (int)(isset($_POST['device_id']) ? $_POST['device_id'] : 0);
    if ($name === '' || strlen($name) > 100 || !preg_match('//u', $name) || $deviceId < 1) api_clients_reply(false, 'Enter a client name and select a device.', null, 400);
    $check = $db->prepare('SELECT id FROM devices WHERE id=? AND is_active=1');
    if (!$check) api_clients_reply(false, 'Could not validate the selected device.', null, 500);
    $check->bind_param('i', $deviceId); $check->execute(); $device = $check->get_result()->fetch_assoc(); $check->close();
    if (!$device) api_clients_reply(false, 'Selected device is unavailable.', null, 400);
    try { $credentials = api_client_create($db, $deviceId, $name); }
    catch (Throwable $e) { error_log('API client creation failed.'); api_clients_reply(false, 'Could not create API client.', null, 500); }
    api_clients_reply(true, 'API client created.', $credentials, 201);
}

if ($id < 1) api_clients_reply(false, 'Invalid API client.', null, 400);
if ($action === 'set_status') {
    $status = isset($_POST['status']) ? (string)$_POST['status'] : '';
    if (!in_array($status, array('active', 'disabled'), true)) api_clients_reply(false, 'Invalid client status.', null, 400);
    $db->begin_transaction();
    $stmt = $db->prepare('UPDATE api_clients SET status=?,updated_at=NOW() WHERE id=?');
    if (!$stmt) { $db->rollback(); api_clients_reply(false, 'Could not update client.', null, 500); }
    $stmt->bind_param('si', $status, $id); $ok = $stmt->execute(); $found = $stmt->affected_rows > 0; $stmt->close();
    if ($ok && $status === 'disabled') {
        $tokens = $db->prepare('UPDATE api_access_tokens SET revoked_at=COALESCE(revoked_at,NOW()) WHERE api_client_id=?');
        if (!$tokens) $ok = false;
        else { $tokens->bind_param('i', $id); $ok = $tokens->execute(); $tokens->close(); }
    }
    if (!$ok) { $db->rollback(); api_clients_reply(false, 'Could not update client status.', null, 500); }
    $db->commit();
    if (!$found) {
        $exists = $db->prepare('SELECT id FROM api_clients WHERE id=?'); $exists->bind_param('i', $id); $exists->execute(); $found = (bool)$exists->get_result()->fetch_assoc(); $exists->close();
        if (!$found) api_clients_reply(false, 'API client not found.', null, 404);
    }
    api_clients_reply(true, $status === 'active' ? 'API client enabled.' : 'API client disabled; existing tokens were revoked.');
}
if ($action === 'revoke_tokens') {
    $exists = $db->prepare('SELECT id FROM api_clients WHERE id=?'); $exists->bind_param('i', $id); $exists->execute(); $found = (bool)$exists->get_result()->fetch_assoc(); $exists->close();
    if (!$found) api_clients_reply(false, 'API client not found.', null, 404);
    $stmt = $db->prepare('UPDATE api_access_tokens SET revoked_at=COALESCE(revoked_at,NOW()) WHERE api_client_id=?');
    if (!$stmt) api_clients_reply(false, 'Could not revoke tokens.', null, 500);
    $stmt->bind_param('i', $id); $ok = $stmt->execute(); $stmt->close();
    api_clients_reply($ok, $ok ? 'All API access tokens were revoked.' : 'Could not revoke tokens.', null, $ok ? 200 : 500);
}
if ($action === 'regenerate') {
    try { $credentials = api_client_rotate($db, $id); }
    catch (Throwable $e) { error_log('API client credential rotation failed.'); api_clients_reply(false, 'Could not regenerate credentials.', null, 500); }
    api_clients_reply(true, 'Credentials regenerated. Existing tokens were revoked.', $credentials);
}
api_clients_reply(false, 'Unknown action.', null, 400);
