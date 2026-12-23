<?php
require_once 'auth.php';
auth_require_roles(array('sadmin', 'admin'));
require_once 'db_connect.php';

function user_api_reply($status, $message, $code, $data = null)
{
    http_response_code($code);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode(array('status' => $status, 'message' => $message, 'data' => $data));
    exit;
}

$actorRole = $_SESSION['role'];
if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    $q = '%' . trim(isset($_GET['q']) ? (string)$_GET['q'] : '') . '%';
    if ($actorRole === 'sadmin') {
        $stmt = $db->prepare('SELECT id,name,username,role,is_active FROM users WHERE name LIKE ? OR username LIKE ? ORDER BY name,username');
    } else {
        $stmt = $db->prepare("SELECT id,name,username,role,is_active FROM users WHERE role='user' AND (name LIKE ? OR username LIKE ?) ORDER BY name,username");
    }
    $stmt->bind_param('ss', $q, $q);
    $stmt->execute();
    $rows = array();
    $result = $stmt->get_result();
    while ($row = $result->fetch_assoc()) $rows[] = $row;
    user_api_reply('success', '', 200, $rows);
}

auth_require_csrf();
$action = isset($_POST['action']) ? (string)$_POST['action'] : '';
$id = isset($_POST['id']) ? (int)$_POST['id'] : 0;
if ($action === 'create' || $action === 'save') {
    $name = trim(isset($_POST['name']) ? (string)$_POST['name'] : '');
    $username = trim(isset($_POST['username']) ? (string)$_POST['username'] : '');
    $role = $actorRole === 'admin' ? 'user' : (isset($_POST['role']) ? (string)$_POST['role'] : 'user');
    $password = isset($_POST['password']) ? (string)$_POST['password'] : '';
    if ($name === '' || $username === '' || strlen($name) > 255 || strlen($username) > 255 || !in_array($role, array('sadmin','admin','user'), true)) user_api_reply('failed', 'Enter valid user details.', 400);
    if ($action === 'create') {
        if (strlen($password) < 12) user_api_reply('failed', 'Password must contain at least 12 characters.', 400);
        $hash = auth_password_hash($password); $salt = bin2hex(random_bytes(32));
        $stmt = $db->prepare('INSERT INTO users (name,username,password,salt,role,is_active) VALUES (?,?,?,?,?,1)');
        $stmt->bind_param('sssss', $name, $username, $hash, $salt, $role);
        user_api_reply($stmt->execute() ? 'success' : 'failed', $stmt->error ? 'Username may already exist.' : 'User created.', $stmt->error ? 400 : 200);
    }
    $check = $db->prepare('SELECT role FROM users WHERE id=?'); $check->bind_param('i', $id); $check->execute(); $target = $check->get_result()->fetch_assoc();
    if (!$target || !auth_can_manage_user($actorRole, $target['role'])) user_api_reply('failed', 'User not found or not permitted.', 404);
    $stmt = $db->prepare('UPDATE users SET name=?,username=?,role=? WHERE id=?'); $stmt->bind_param('sssi', $name, $username, $role, $id);
    if (!$stmt->execute()) user_api_reply('failed', 'Could not save user. Username may already exist.', 400);
    if ($password !== '') {
        if (strlen($password) < 12) user_api_reply('failed', 'Password must contain at least 12 characters.', 400);
        $hash = auth_password_hash($password); $pw = $db->prepare('UPDATE users SET password=? WHERE id=?'); $pw->bind_param('si', $hash, $id); $pw->execute();
    }
    user_api_reply('success', 'User saved.', 200);
}

if ($action === 'delete' || $action === 'restore') {
    $check = $db->prepare('SELECT role FROM users WHERE id=?'); $check->bind_param('i', $id); $check->execute(); $target = $check->get_result()->fetch_assoc();
    if (!$target || !auth_can_manage_user($actorRole, $target['role'])) user_api_reply('failed', 'User not found or not permitted.', 404);
    if ($id === (int)$_SESSION['userID'] && $action === 'delete') user_api_reply('failed', 'You cannot deactivate your own account.', 400);
    if ($target['role'] === 'sadmin' && $action === 'delete') {
        $count = $db->query("SELECT COUNT(*) AS total FROM users WHERE role='sadmin' AND is_active=1")->fetch_assoc();
        $active = $db->prepare('SELECT is_active FROM users WHERE id=?'); $active->bind_param('i',$id); $active->execute();
        if ((int)$active->get_result()->fetch_assoc()['is_active'] && (int)$count['total'] <= 1) user_api_reply('failed', 'The last active SAdmin cannot be deactivated.', 400);
    }
    $value = $action === 'restore' ? 1 : 0; $stmt = $db->prepare('UPDATE users SET is_active=? WHERE id=?'); $stmt->bind_param('ii',$value,$id);
    user_api_reply($stmt->execute() ? 'success' : 'failed', $stmt->error ? 'Could not update user.' : ($value ? 'User restored.' : 'User deactivated.'), $stmt->error ? 500 : 200);
}
user_api_reply('failed', 'Unknown action.', 400);
