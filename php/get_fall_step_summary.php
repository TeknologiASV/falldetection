<?php
require_once 'auth.php';
auth_require_login(true);
require_once 'db_connect.php';

function fall_summary_reply($status, $message, $data = null, $httpStatus = 200)
{
    http_response_code($httpStatus);
    header('Content-Type: application/json; charset=utf-8');
    $response = array('status' => $status, 'message' => $message);
    if ($data !== null) $response['data'] = $data;
    echo json_encode($response);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    $options = array('buildings' => array(), 'rooms' => array(), 'sensors' => array());
    $result = $db->query('SELECT id, building_name FROM buildings WHERE is_active = 1 ORDER BY building_name');
    while ($result && $row = $result->fetch_assoc()) $options['buildings'][] = $row;
    $result = $db->query('SELECT r.id, r.room_name, r.room_number, f.building_id FROM rooms r JOIN floors f ON f.id = r.floor_id JOIN buildings b ON b.id = f.building_id WHERE r.is_active = 1 AND f.is_active = 1 AND b.is_active = 1 ORDER BY b.building_name, f.floor_number, r.room_name');
    while ($result && $row = $result->fetch_assoc()) $options['rooms'][] = $row;
    $result = $db->query('SELECT id, device_name FROM devices WHERE is_active = 1 ORDER BY device_name');
    while ($result && $row = $result->fetch_assoc()) $options['sensors'][] = $row;
    fall_summary_reply('success', '', $options);
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Allow: GET, POST');
    fall_summary_reply('failed', 'Unsupported request method.', null, 405);
}

if (!isset($_POST['startDate'], $_POST['endDate'])) {
    fall_summary_reply('failed', 'Missing date range.', null, 400);
}
$startDate = trim((string)$_POST['startDate']);
$endDate = trim((string)$_POST['endDate']);
$datePattern = '/^\d{4}-\d{2}-\d{2} \d{2}:\d{2}:\d{2}$/';
if (!preg_match($datePattern, $startDate) || !preg_match($datePattern, $endDate) || $startDate > $endDate) {
    fall_summary_reply('failed', 'Invalid date range.', null, 400);
}

$buildingId = isset($_POST['buildingId']) ? max(0, (int)$_POST['buildingId']) : 0;
$roomId = isset($_POST['roomId']) ? max(0, (int)$_POST['roomId']) : 0;
$sensorId = isset($_POST['sensorId']) ? max(0, (int)$_POST['sensorId']) : 0;
$sensorName = '';
if ($sensorId > 0) {
    $sensorStmt = $db->prepare('SELECT device_name FROM devices WHERE id = ? AND is_active = 1 LIMIT 1');
    if (!$sensorStmt) fall_summary_reply('failed', 'Could not prepare sensor filter.', null, 500);
    $sensorStmt->bind_param('i', $sensorId);
    if (!$sensorStmt->execute()) {
        $sensorStmt->close();
        fall_summary_reply('failed', 'Could not load sensor filter.', null, 500);
    }
    $sensor = $sensorStmt->get_result()->fetch_assoc();
    $sensorStmt->close();
    if (!$sensor) fall_summary_reply('failed', 'Selected sensor is unavailable.', null, 400);
    $sensorName = $sensor['device_name'];
}

if ($roomId > 0 && $buildingId > 0) {
    $roomCheck = $db->prepare('SELECT r.id FROM rooms r JOIN floors f ON f.id = r.floor_id WHERE r.id = ? AND f.building_id = ? AND r.is_active = 1 AND f.is_active = 1');
    if (!$roomCheck) fall_summary_reply('failed', 'Could not validate room filter.', null, 500);
    $roomCheck->bind_param('ii', $roomId, $buildingId);
    $roomCheck->execute();
    $validRoom = $roomCheck->get_result()->fetch_assoc();
    $roomCheck->close();
    if (!$validRoom) fall_summary_reply('failed', 'Selected room does not belong to the selected building.', null, 400);
}

function fall_summary_value($db, $table, $valueColumn, $startDate, $endDate, $sensorName, $buildingId, $roomId)
{
    $sql = 'SELECT COALESCE(SUM(t.`' . $valueColumn . '`), 0) AS total, MIN(t.`Date`) AS first_date, MAX(t.`Date`) AS last_date FROM `' . $table . '` t WHERE t.`Date` >= ? AND t.`Date` <= ? AND (? = \'\' OR t.`Device` = ?) AND ((? = 0 AND ? = 0) OR EXISTS (SELECT 1 FROM device_room_assignments a JOIN devices d ON d.id = a.device_id JOIN rooms r ON r.id = a.room_id JOIN floors f ON f.id = r.floor_id JOIN buildings b ON b.id = f.building_id WHERE d.device_name = t.`Device` AND a.assigned_at <= t.`Date` AND (a.unassigned_at IS NULL OR t.`Date` < a.unassigned_at) AND (? = 0 OR r.id = ?) AND (? = 0 OR b.id = ?)))';
    $stmt = $db->prepare($sql);
    if (!$stmt) return false;
    $stmt->bind_param('ssssiiiiii', $startDate, $endDate, $sensorName, $sensorName, $roomId, $buildingId, $roomId, $roomId, $buildingId, $buildingId);
    if (!$stmt->execute()) {
        $stmt->close();
        return false;
    }
    $row = $stmt->get_result()->fetch_assoc();
    $stmt->close();
    return $row;
}

$fall = fall_summary_value($db, 'fall', 'Fall', $startDate, $endDate, $sensorName, $buildingId, $roomId);
$steps = fall_summary_value($db, 'step', 'step', $startDate, $endDate, $sensorName, $buildingId, $roomId);
if ($fall === false || $steps === false) fall_summary_reply('failed', 'Could not load fall detection summary.', null, 500);

$minutes = 0;
if ($steps['first_date'] !== null && $steps['last_date'] !== null) {
    $minutes = (int)floor((strtotime($steps['last_date']) - strtotime($steps['first_date'])) / 60);
}

fall_summary_reply('success', '', array(
    'fallCount' => (int)$fall['total'],
    'stepCount' => (int)$steps['total'],
    'minutes' => max(0, $minutes)
));
