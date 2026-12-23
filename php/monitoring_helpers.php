<?php
function monitoring_latest_activity($db, $deviceName)
{
    $latest = null;
    foreach (array('pointCloud', 'step', 'fall') as $table) {
        $sql = 'SELECT `Date` FROM `' . $table . '` WHERE `Device` = ? ORDER BY `Date` DESC LIMIT 1';
        $stmt = $db->prepare($sql);
        if (!$stmt) {
            continue;
        }
        $stmt->bind_param('s', $deviceName);
        if ($stmt->execute()) {
            $result = $stmt->get_result();
            $row = $result ? $result->fetch_assoc() : null;
            if ($row && ($latest === null || strtotime($row['Date']) > strtotime($latest))) {
                $latest = $row['Date'];
            }
        }
        $stmt->close();
    }
    return $latest;
}

function monitoring_connection_status($lastSeen)
{
    if (!$lastSeen) {
        return 'Never connected';
    }
    $age = time() - strtotime($lastSeen);
    if ($age <= 30) {
        return 'Online';
    }
    if ($age <= 120) {
        return 'Warning';
    }
    return 'Offline';
}

function monitoring_status_badge($status)
{
    $classes = array(
        'Online' => 'success',
        'Warning' => 'warning',
        'Offline' => 'secondary',
        'Never connected' => 'secondary',
        'Fall detected' => 'danger',
        'Normal' => 'success'
    );
    return isset($classes[$status]) ? $classes[$status] : 'secondary';
}
?>
