<?php
require_once 'auth.php';
auth_require_login(true);
require_once 'db_connect.php';
require_once 'monitoring_helpers.php';

$roomId = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$roomStmt = $db->prepare('SELECT r.*, f.floor_name, f.floor_number, b.building_name FROM rooms r JOIN floors f ON f.id = r.floor_id JOIN buildings b ON b.id = f.building_id WHERE r.id = ? AND r.is_active = 1');
$roomStmt->bind_param('i', $roomId);
$roomStmt->execute();
$room = $roomStmt->get_result()->fetch_assoc();
if (!$room) {
    http_response_code(404);
    exit('Room not found.');
}

$deviceStmt = $db->prepare('SELECT d.id, d.device_name, d.is_active, a.assigned_at FROM device_room_assignments a JOIN devices d ON d.id = a.device_id WHERE a.room_id = ? AND a.unassigned_at IS NULL ORDER BY d.device_name');
$deviceStmt->bind_param('i', $roomId);
$deviceStmt->execute();
$devices = $deviceStmt->get_result();
$deviceRows = array();
while ($device = $devices->fetch_assoc()) {
    $device['last_seen'] = monitoring_latest_activity($db, $device['device_name']);
    $device['connection_status'] = monitoring_connection_status($device['last_seen']);
    $stepStmt = $db->prepare('SELECT `Date`, `step` FROM step WHERE Device = ? AND `Date` >= ? ORDER BY `Date` DESC LIMIT 1');
    $stepStmt->bind_param('ss', $device['device_name'], $device['assigned_at']);
    $stepStmt->execute();
    $device['latest_step'] = $stepStmt->get_result()->fetch_assoc();
    $stepStmt->close();
    $deviceRows[] = $device;
}

$fallStmt = $db->prepare('SELECT f.`Date`, f.`Device` FROM fall f JOIN devices d ON d.device_name = f.`Device` JOIN device_room_assignments a ON a.device_id = d.id AND a.room_id = ? AND f.`Date` >= a.assigned_at AND (a.unassigned_at IS NULL OR f.`Date` < a.unassigned_at) WHERE f.`Fall` = 1 ORDER BY f.`Date` DESC LIMIT 30');
$fallStmt->bind_param('i', $roomId);
$fallStmt->execute();
$falls = $fallStmt->get_result();
?>

<section class="content-header"><div class="container-fluid"><h1><?=auth_escape($room['room_name'])?> <small><?=auth_escape($room['room_number'])?></small></h1><div><?=auth_escape($room['building_name'])?> · <?=auth_escape($room['floor_name'])?></div></div></section>
<section class="content">
    <div class="card"><div class="card-body">
        <?php if ($room['room_image']): ?><img src="<?=auth_escape($room['room_image'])?>" alt="Room" class="img-fluid mb-3" style="max-height:240px"><?php endif; ?>
        <p><?=nl2br(auth_escape($room['description']))?></p>
        <h4>Assigned sensors</h4>
        <?php if (!$deviceRows): ?><p class="text-muted">No sensors are assigned to this room.</p><?php else: ?>
        <div class="table-responsive"><table class="table table-sm"><thead><tr><th>Device</th><th>Connection</th><th>Last activity</th><th>Latest steps</th></tr></thead><tbody>
        <?php foreach ($deviceRows as $device): ?><tr><td><?=auth_escape($device['device_name'])?> <?php if (!$device['is_active']): ?><span class="badge badge-secondary">Inactive</span><?php endif; ?></td><td><span class="badge badge-<?=monitoring_status_badge($device['connection_status'])?>"><?=auth_escape($device['connection_status'])?></span></td><td><?= $device['last_seen'] ? auth_escape($device['last_seen']) : 'No data' ?></td><td><?= $device['latest_step'] ? (int)$device['latest_step']['step'] . ' (' . auth_escape($device['latest_step']['Date']) . ')' : 'No data' ?></td></tr><?php endforeach; ?>
        </tbody></table></div><?php endif; ?>
        <h4 class="mt-4">Recent fall incidents</h4>
        <div class="table-responsive"><table class="table table-sm"><thead><tr><th>Date</th><th>Device</th></tr></thead><tbody>
        <?php $hasFalls = false; while ($fall = $falls->fetch_assoc()): $hasFalls = true; ?><tr><td><?=auth_escape($fall['Date'])?></td><td><?=auth_escape($fall['Device'])?></td></tr><?php endwhile; ?>
        <?php if (!$hasFalls): ?><tr><td colspan="2" class="text-muted">No fall incidents recorded for this room.</td></tr><?php endif; ?>
        </tbody></table></div>
    </div></div>
</section>
