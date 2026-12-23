<?php
require_once 'db_connect.php';
require_once 'auth.php';

auth_start_session();

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !isset($_POST['userEmail'], $_POST['userPassword'])) {
    header('Location: ../login.html', true, 303);
    exit;
}

$username = trim((string)$_POST['userEmail']);
$plainPassword = (string)$_POST['userPassword'];

$stmt = $db->prepare('SELECT id, name, password, salt, role FROM users WHERE username = ? AND is_active = 1 LIMIT 1');
if ($stmt === false) {
    error_log('Could not prepare login query.');
    http_response_code(500);
    exit('Login is temporarily unavailable.');
}

$stmt->bind_param('s', $username);
if (!$stmt->execute()) {
    error_log('Login query failed.');
    http_response_code(500);
    exit('Login is temporarily unavailable.');
}

$result = $stmt->get_result();
$row = $result ? $result->fetch_assoc() : null;
$legacyPassword = false;
$validPassword = $row && auth_password_verify($plainPassword, $row['password'], $row['salt'], $legacyPassword);

if (!$validPassword) {
    http_response_code(401);
    echo '<script>alert("Login unsuccessful, password or username is not matched");window.location.href="../login.html";</script>';
    exit;
}

if ($legacyPassword) {
    $newHash = auth_password_hash($plainPassword);
    if ($newHash !== false) {
        $upgrade = $db->prepare('UPDATE users SET password = ? WHERE id = ?');
        if ($upgrade) {
            $userId = (int)$row['id'];
            $upgrade->bind_param('si', $newHash, $userId);
            if (!$upgrade->execute()) {
                error_log('Legacy password rehash did not complete; account remains on legacy verification.');
            }
            $upgrade->close();
        } else {
            error_log('Legacy password rehash could not be prepared.');
        }
    }
}

auth_login_success($row['id'], $row['name'], $row['role']);
$stmt->close();
$db->close();
header('Location: ../index.php', true, 303);
exit;
?>
