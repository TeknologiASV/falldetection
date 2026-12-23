<?php
require_once 'auth.php';
auth_require_login(true);
require_once 'db_connect.php';
require_once 'monitoring_helpers.php';

$todayStart = date('Y-m-d 00:00:00');
$todayEnd = date('Y-m-d 23:59:59');
$fallToday = 0;
$fallStmt = $db->prepare('SELECT COUNT(*) AS total FROM fall WHERE `Fall` = 1 AND `Date` BETWEEN ? AND ?');
$fallStmt->bind_param('ss', $todayStart, $todayEnd);
$fallStmt->execute();
$fallToday = (int)$fallStmt->get_result()->fetch_assoc()['total'];
$fallStmt->close();

$roomQuery = "SELECT r.id, r.room_name, r.room_number, r.description, r.is_active,
                     f.floor_name, f.floor_number, b.building_name,
                     d.id AS device_id, d.device_name
              FROM rooms r
              JOIN floors f ON f.id = r.floor_id
              JOIN buildings b ON b.id = f.building_id
              LEFT JOIN device_room_assignments a ON a.room_id = r.id AND a.unassigned_at IS NULL
              LEFT JOIN devices d ON d.id = a.device_id
              WHERE r.is_active = 1 AND f.is_active = 1 AND b.is_active = 1
              ORDER BY b.building_name, f.floor_number, r.room_name";
$roomResult = $db->query($roomQuery);
$rooms = array();
$sensorTotal = 0;
$onlineTotal = 0;
$warningTotal = 0;
$offlineTotal = 0;

while ($row = $roomResult->fetch_assoc()) {
    $roomId = (int)$row['id'];
    if (!isset($rooms[$roomId])) {
        $rooms[$roomId] = array(
            'id' => $roomId,
            'room_name' => $row['room_name'],
            'room_number' => $row['room_number'],
            'floor_name' => $row['floor_name'],
            'floor_number' => $row['floor_number'],
            'building_name' => $row['building_name'],
            'sensors' => 0,
            'online' => 0,
            'warning' => 0,
            'offline' => 0,
            'latest' => null,
            'falls' => 0
        );
    }
    if ($row['device_id'] !== null) {
        $room =& $rooms[$roomId];
        $room['sensors']++;
        $sensorTotal++;
        $lastSeen = monitoring_latest_activity($db, $row['device_name']);
        $status = monitoring_connection_status($lastSeen);
        if ($status === 'Online') {
            $room['online']++;
        } elseif ($status === 'Warning') {
            $room['warning']++;
        } else {
            $room['offline']++;
        }
        if ($lastSeen && ($room['latest'] === null || strtotime($lastSeen) > strtotime($room['latest']))) {
            $room['latest'] = $lastSeen;
        }
        $fallStmt = $db->prepare('SELECT COUNT(*) AS total FROM fall f JOIN device_room_assignments a ON a.device_id = ? AND a.room_id = ? AND f.Device = ? AND f.`Date` >= a.assigned_at AND (a.unassigned_at IS NULL OR f.`Date` < a.unassigned_at) WHERE f.`Fall` = 1 AND f.`Date` BETWEEN ? AND ?');
        $fallStmt->bind_param('iisss', $row['device_id'], $roomId, $row['device_name'], $todayStart, $todayEnd);
        $fallStmt->execute();
        $room['falls'] += (int)$fallStmt->get_result()->fetch_assoc()['total'];
        $fallStmt->close();
        unset($room);
    }
}

$totalRooms = count($rooms);
$activeDevicesResult = $db->query('SELECT COUNT(*) AS total FROM devices');
$totalSensors = (int)$activeDevicesResult->fetch_assoc()['total'];
$deviceResult = $db->query('SELECT device_name FROM devices');
while ($device = $deviceResult->fetch_assoc()) {
    $status = monitoring_connection_status(monitoring_latest_activity($db, $device['device_name']));
    if ($status === 'Online') {
        $onlineTotal++;
    } elseif ($status === 'Warning') {
        $warningTotal++;
    } else {
        $offlineTotal++;
    }
}
$roomCount = (int)$db->query('SELECT COUNT(*) AS total FROM rooms r JOIN floors f ON f.id=r.floor_id JOIN buildings b ON b.id=f.building_id WHERE r.is_active=1 AND f.is_active=1 AND b.is_active=1')->fetch_assoc()['total'];
$latestFalls = $fallToday;
?>

<section class="content-header"><div class="container-fluid"><h1 class="m-0">Room Monitoring</h1><small>Live device activity from fall, step, and point-cloud records</small></div></section>
<section class="content"><div class="container-fluid">
    <div class="row">
        <?php foreach (array(
            array('Rooms', $roomCount, 'door-open', 'info'),
            array('Sensors', $totalSensors, 'broadcast-tower', 'primary'),
            array('Online', $onlineTotal, 'wifi', 'success'),
            array('Warning', $warningTotal, 'exclamation-triangle', 'warning'),
            array('Offline', $offlineTotal, 'unlink', 'secondary'),
            array('Falls Today', $latestFalls, 'user-injured', 'danger')
        ) as $card): ?>
        <div class="col-6 col-md-4 col-xl-2"><div class="small-box bg-<?=$card[3]?>"><div class="inner"><h3><?=$card[1]?></h3><p><?=auth_escape($card[0])?></p></div><div class="icon"><i class="fas fa-<?=$card[2]?>"></i></div></div></div>
        <?php endforeach; ?>
    </div>
    <?php if (!$rooms): ?><div class="alert alert-info">No active rooms have been added yet.</div><?php endif; ?>
    <div class="row">
    <?php $previousGroup = null; foreach ($rooms as $room):
        $groupName = $room['building_name'] . ' · ' . $room['floor_name'];
        if ($groupName !== $previousGroup):
            $previousGroup = $groupName;
    ?>
        <div class="col-12"><h3 class="mt-3 mb-2"><?=auth_escape($groupName)?></h3></div>
    <?php endif;
        if ($room['falls'] > 0) {
            $roomStatus = 'Fall detected';
        } elseif ($room['sensors'] === 0 || $room['offline'] === $room['sensors']) {
            $roomStatus = 'Offline';
        } elseif ($room['warning'] > 0 || $room['offline'] > 0) {
            $roomStatus = 'Warning';
        } else {
            $roomStatus = 'Normal';
        }
        $statusClass = monitoring_status_badge($roomStatus);
    ?>
        <div class="col-sm-6 col-xl-4"><a href="#room<?=$room['id']?>" data-file="php/room_details.php?id=<?=$room['id']?>" class="room-card-link link">
            <div class="card card-outline card-<?=$statusClass?>"><div class="card-header"><h3 class="card-title"><?=auth_escape($room['room_name'])?> <small><?=auth_escape($room['room_number'])?></small></h3><span class="badge badge-<?=$statusClass?> float-right"><?=auth_escape($roomStatus)?></span></div>
                <div class="card-body">
                    <div><?=auth_escape($room['building_name'])?> · <?=auth_escape($room['floor_name'])?></div>
                    <div class="mt-2"><strong>Sensors:</strong> <?=$room['sensors']?> &nbsp; <strong>Falls today:</strong> <?=$room['falls']?></div>
                    <div class="mt-1"><strong>Connectivity:</strong> <?=$room['online']?> online · <?=$room['warning']?> warning · <?=$room['offline']?> offline</div>
                    <div class="text-muted mt-1"><small>Last activity: <?= $room['latest'] ? auth_escape($room['latest']) : 'No data' ?></small></div>
                </div>
            </div>
        </a></div>
    <?php endforeach; ?>
    </div>
</div></section>
