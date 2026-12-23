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

if (!isset($_POST['userName'], $_POST['userEmail'])) {
    http_response_code(400);
    echo json_encode(array('status' => 'failed', 'message' => 'Please fill in all fields'));
    exit;
}

$name = trim((string)$_POST['userName']);
$username = trim((string)$_POST['userEmail']);
$id = (int)$_SESSION['userID'];

if ($name === '' || $username === '' || strlen($name) > 255 || strlen($username) > 255) {
    http_response_code(400);
    echo json_encode(array('status' => 'failed', 'message' => 'Please provide a valid name and username'));
    exit;
}

$stmt = $db->prepare('UPDATE users SET name = ?, username = ? WHERE id = ?');
if (!$stmt) {
    error_log('Profile update statement could not be prepared.');
    http_response_code(500);
    echo json_encode(array('status' => 'failed', 'message' => 'Profile update failed'));
    exit;
}

$stmt->bind_param('ssi', $name, $username, $id);
if ($stmt->execute()) {
    $_SESSION['name'] = $name;
    echo json_encode(array('status' => 'success', 'message' => 'Your name and username were updated successfully.'));
} else {
    error_log('Profile update query failed.');
    http_response_code(400);
    echo json_encode(array('status' => 'failed', 'message' => 'Profile update failed. Username may already be in use.'));
}
$stmt->close();
$db->close();
?>
