<?php
header('Content-Type: application/json; charset=utf-8');

function trigger_alarm_reply($httpStatus, $payload)
{
    http_response_code($httpStatus);
    echo json_encode($payload);
    exit;
}

if (isset($_SERVER['REQUEST_METHOD']) && strtoupper($_SERVER['REQUEST_METHOD']) !== 'POST') {
    header('Allow: POST');
    trigger_alarm_reply(405, array('success' => false, 'message' => 'POST method required'));
}

$rawBody = file_get_contents('php://input');
$request = json_decode($rawBody, true);
if (!is_array($request) || !isset($request['event_uuid']) || !is_string($request['event_uuid']) || trim($request['event_uuid']) === '') {
    trigger_alarm_reply(400, array('success' => false, 'message' => 'event_uuid is required'));
}

$eventUuid = trim($request['event_uuid']);
if (!preg_match('/^[0-9a-f]{8}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{12}$/i', $eventUuid)) {
    trigger_alarm_reply(400, array('success' => false, 'message' => 'event_uuid must be a valid UUID'));
}

define('DB_CONNECT_JSON_ERRORS', true);
require_once __DIR__ . '/php/db_connect.php';

try {
    if (!$db->begin_transaction()) {
        trigger_alarm_reply(500, array('success' => false, 'message' => 'Alarm processing failed'));
    }

    $select = $db->prepare('SELECT id, event_uuid, device_name, alarm_type, detected_at, status FROM fall_alarms WHERE event_uuid = ? LIMIT 1 FOR UPDATE');
    if (!$select) {
        $db->rollback();
        trigger_alarm_reply(500, array('success' => false, 'message' => 'Alarm processing failed'));
    }
    $select->bind_param('s', $eventUuid);
    if (!$select->execute()) {
        $select->close();
        $db->rollback();
        trigger_alarm_reply(500, array('success' => false, 'message' => 'Alarm processing failed'));
    }
    $alarm = $select->get_result()->fetch_assoc();
    $select->close();

    if (!$alarm) {
        $db->commit();
        trigger_alarm_reply(404, array('success' => false, 'message' => 'Alarm event not found'));
    }

    if ($alarm['status'] === 'sent') {
        $db->commit();
        trigger_alarm_reply(200, array(
            'success' => true,
            'event_uuid' => $eventUuid,
            'status' => 'sent',
            'message' => 'Notification was already processed'
        ));
    }

    if ($alarm['status'] === 'failed') {
        $db->commit();
        trigger_alarm_reply(500, array(
            'success' => false,
            'event_uuid' => $eventUuid,
            'status' => 'failed',
            'message' => 'Notification processing previously failed'
        ));
    }

    if ($alarm['status'] !== 'pending') {
        $db->rollback();
        trigger_alarm_reply(500, array(
            'success' => false,
            'event_uuid' => $eventUuid,
            'status' => $alarm['status'],
            'message' => 'Alarm has an unsupported processing status'
        ));
    }

    $attempt = $db->prepare('UPDATE fall_alarms SET attempt_count = attempt_count + 1 WHERE id = ?');
    if (!$attempt) {
        $db->rollback();
        trigger_alarm_reply(500, array('success' => false, 'event_uuid' => $eventUuid, 'message' => 'Alarm processing failed'));
    }
    $attempt->bind_param('i', $alarm['id']);
    if (!$attempt->execute()) {
        $attempt->close();
        $db->rollback();
        trigger_alarm_reply(500, array('success' => false, 'event_uuid' => $eventUuid, 'message' => 'Alarm processing failed'));
    }
    $attempt->close();

    // No notification sender exists in this repository. Keep the event failed
    // until the existing provider integration is connected; never claim sent.
    $notificationError = 'No fall alarm notification provider is configured.';
    $failed = $db->prepare("UPDATE fall_alarms SET status = 'failed', last_error = ?, processed_at = NULL WHERE id = ?");
    if (!$failed) {
        $db->rollback();
        trigger_alarm_reply(500, array('success' => false, 'event_uuid' => $eventUuid, 'message' => 'Alarm processing failed'));
    }
    $failed->bind_param('si', $notificationError, $alarm['id']);
    if (!$failed->execute()) {
        $failed->close();
        $db->rollback();
        trigger_alarm_reply(500, array('success' => false, 'event_uuid' => $eventUuid, 'message' => 'Alarm processing failed'));
    }
    $failed->close();

    if (!$db->commit()) {
        $db->rollback();
        trigger_alarm_reply(500, array('success' => false, 'event_uuid' => $eventUuid, 'message' => 'Alarm processing failed'));
    }

    trigger_alarm_reply(500, array(
        'success' => false,
        'event_uuid' => $eventUuid,
        'status' => 'failed',
        'message' => 'Notification processing failed'
    ));
} catch (Throwable $exception) {
    $db->rollback();
    error_log('Fall alarm processing failed for event ' . $eventUuid . ': ' . $exception->getMessage());
    trigger_alarm_reply(500, array('success' => false, 'event_uuid' => $eventUuid, 'message' => 'Alarm processing failed'));
}
