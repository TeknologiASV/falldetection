<?php
require_once 'auth.php';
auth_require_login(true);

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    header('Allow: POST');
    exit;
}
auth_require_csrf();

require_once 'db_connect.php';

if (!isset($_POST['oldPassword'], $_POST['newPassword'], $_POST['confirmPassword'])) {
    http_response_code(400);
    echo json_encode(array('status' => 'failed', 'message' => 'Please fill in all the fields'));
    exit;
}

$oldPassword = (string)$_POST['oldPassword'];
$newPassword = (string)$_POST['newPassword'];
$confirmPassword = (string)$_POST['confirmPassword'];
$id = (int)$_SESSION['userID'];

if ($newPassword !== $confirmPassword || strlen($newPassword) < 12) {
    http_response_code(400);
    echo json_encode(array('status' => 'failed', 'message' => 'New password and confirmation must match and contain at least 12 characters.'));
    exit;
}

$stmt = $db->prepare('SELECT password, salt FROM users WHERE id = ? LIMIT 1');
if (!$stmt) {
    error_log('Password lookup statement could not be prepared.');
    http_response_code(500);
    echo json_encode(array('status' => 'failed', 'message' => 'Password change failed'));
    exit;
}
$stmt->bind_param('i', $id);
$stmt->execute();
$result = $stmt->get_result();
$row = $result ? $result->fetch_assoc() : null;
$stmt->close();

$legacyPassword = false;
if (!$row || !auth_password_verify($oldPassword, $row['password'], $row['salt'], $legacyPassword)) {
    http_response_code(400);
    echo json_encode(array('status' => 'failed', 'message' => 'Old password is not matched'));
    exit;
}

$newHash = auth_password_hash($newPassword);
if ($newHash === false) {
    error_log('Password hash generation failed.');
    http_response_code(500);
    echo json_encode(array('status' => 'failed', 'message' => 'Password change failed'));
    exit;
}

$update = $db->prepare('UPDATE users SET password = ? WHERE id = ?');
if (!$update) {
    error_log('Password update statement could not be prepared.');
    http_response_code(500);
    echo json_encode(array('status' => 'failed', 'message' => 'Password change failed'));
    exit;
}
$update->bind_param('si', $newHash, $id);
if ($update->execute()) {
    echo json_encode(array('status' => 'success', 'message' => 'Password updated successfully.'));
} else {
    error_log('Password update query failed.');
    http_response_code(500);
    echo json_encode(array('status' => 'failed', 'message' => 'Password change failed'));
}
$update->close();
$db->close();
?>
