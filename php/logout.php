<?php
require_once 'auth.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    header('Allow: POST');
    exit('Method not allowed.');
}

auth_require_csrf();
auth_logout();
header('Location: ../login.html', true, 303);
exit;
?>
