<?php
require_once 'auth.php';
auth_require_login(true);
require_once 'db_connect.php';

function point_cloud_reply($status, $message, $data = null, $httpStatus = 200)
{
    http_response_code($httpStatus);
    header('Content-Type: application/json; charset=utf-8');
    $response = array('status' => $status, 'message' => $message);
    if ($data !== null) $response['data'] = $data;
    echo json_encode($response);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    $sensors = array();
    $result = $db->query('SELECT d.id, d.device_name FROM devices d WHERE d.is_active = 1 AND EXISTS (SELECT 1 FROM pointCloud p WHERE p.Device = d.device_name) ORDER BY d.device_name');
    while ($result && $row = $result->fetch_assoc()) $sensors[] = $row;
    point_cloud_reply('success', '', $sensors);
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Allow: GET, POST');
    point_cloud_reply('failed', 'Unsupported request method.', null, 405);
}

$start = isset($_POST['startDate']) ? trim((string)$_POST['startDate']) : '';
$end = isset($_POST['endDate']) ? trim((string)$_POST['endDate']) : '';
$sensorId = isset($_POST['sensorId']) ? (int)$_POST['sensorId'] : 0;
$datePattern = '/^\d{4}-\d{2}-\d{2} \d{2}:\d{2}:\d{2}$/';
$validDateTime = function ($value) use ($datePattern) {
    if (!preg_match($datePattern, $value)) return false;
    $year = (int)substr($value, 0, 4);
    $month = (int)substr($value, 5, 2);
    $day = (int)substr($value, 8, 2);
    $hour = (int)substr($value, 11, 2);
    $minute = (int)substr($value, 14, 2);
    $second = (int)substr($value, 17, 2);
    return checkdate($month, $day, $year) && $hour < 24 && $minute < 60 && $second < 60;
};
if ($sensorId < 1) {
    point_cloud_reply('failed', 'Select an active sensor.', null, 400);
}
if (!$validDateTime($start) || !$validDateTime($end)) {
    point_cloud_reply('failed', 'The start or end date/time has an invalid format.', null, 400);
}
if ($start > $end) {
    point_cloud_reply('failed', 'Start date/time must be before or equal to end date/time.', null, 400);
}

$sensorStmt = $db->prepare('SELECT device_name FROM devices WHERE id = ? AND is_active = 1 LIMIT 1');
if (!$sensorStmt) point_cloud_reply('failed', 'Could not prepare sensor lookup.', null, 500);
$sensorStmt->bind_param('i', $sensorId);
if (!$sensorStmt->execute()) {
    $sensorStmt->close();
    point_cloud_reply('failed', 'Could not load selected sensor.', null, 500);
}
$sensor = $sensorStmt->get_result()->fetch_assoc();
$sensorStmt->close();
if (!$sensor) point_cloud_reply('failed', 'Selected sensor is unavailable.', null, 400);

$stmt = $db->prepare('SELECT `Date`, x_point, y_point, z_point FROM pointCloud WHERE Device = ? AND `Date` >= ? AND `Date` <= ? ORDER BY `Date`, id LIMIT 20001');
if (!$stmt) point_cloud_reply('failed', 'Could not prepare point-cloud query.', null, 500);
$stmt->bind_param('sss', $sensor['device_name'], $start, $end);
if (!$stmt->execute()) {
    $stmt->close();
    point_cloud_reply('failed', 'Could not load point-cloud data.', null, 500);
}
$result = $stmt->get_result();
$frames = array();
$sampleCount = 0;
while ($row = $result->fetch_assoc()) {
    if ($sampleCount >= 20000) {
        $stmt->close();
        point_cloud_reply('failed', 'The selected range contains more than 20,000 samples. Choose a shorter range.', null, 400);
    }
    $lastIndex = count($frames) - 1;
    if ($lastIndex < 0 || $frames[$lastIndex]['timestamp'] !== $row['Date']) {
        $frames[] = array('timestamp' => $row['Date'], 'x' => array(), 'y' => array(), 'z' => array());
        $lastIndex++;
    }
    $frames[$lastIndex]['x'][] = (float)$row['x_point'];
    $frames[$lastIndex]['y'][] = (float)$row['y_point'];
    $frames[$lastIndex]['z'][] = (float)$row['z_point'];
    $sampleCount++;
}
$stmt->close();
point_cloud_reply('success', '', array('sensor' => $sensor['device_name'], 'sampleCount' => $sampleCount, 'frames' => $frames));
