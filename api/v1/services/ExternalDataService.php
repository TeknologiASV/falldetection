<?php
require_once __DIR__ . '/Api.php';

function api_external_query($db, $sql, $types, $params)
{
    $stmt = $db->prepare($sql);
    if (!$stmt) api_reply(500, false, 'Could not load requested data.', null, 'INTERNAL_ERROR');
    if ($types !== '') {
        $refs = array($types);
        foreach ($params as $key => $value) $refs[] = &$params[$key];
        call_user_func_array(array($stmt, 'bind_param'), $refs);
    }
    if (!$stmt->execute()) { $stmt->close(); api_reply(500, false, 'Could not load requested data.', null, 'INTERNAL_ERROR'); }
    $result = $stmt->get_result(); $rows = array(); while ($row = $result->fetch_assoc()) $rows[] = $row; $stmt->close();
    return $rows;
}

function api_external_filters($resource, $clientId, $input)
{
    $where = array('cb.api_client_id = ?'); $types = 'i'; $params = array($clientId);
    foreach (array('building_id' => 'b.id', 'floor_id' => 'f.id', 'room_id' => 'r.id', 'device_id' => 'd.id') as $key => $column) {
        if (!isset($input[$key]) || $input[$key] === '') continue;
        if (!ctype_digit((string)$input[$key]) || (int)$input[$key] < 1) api_reply(400, false, 'Invalid ' . $key . ' filter.', null, 'VALIDATION_ERROR');
        $where[] = $column . ' = ?'; $types .= 'i'; $params[] = (int)$input[$key];
    }
    if (isset($input['device_name']) && $input['device_name'] !== '') {
        $name = trim((string)$input['device_name']); if (strlen($name) > 100) api_reply(400, false, 'Invalid device_name filter.', null, 'VALIDATION_ERROR');
        $where[] = 'd.device_name = ?'; $types .= 's'; $params[] = $name;
    }
    foreach (array('date_from' => '>=', 'date_to' => '<=') as $key => $op) {
        if (!isset($input[$key]) || $input[$key] === '') continue;
        $value = (string)$input[$key];
        if (!preg_match('/^(\d{4})-(\d{2})-(\d{2})(?: ([0-2]\d):([0-5]\d):([0-5]\d))?$/', $value, $dateParts) || !checkdate((int)$dateParts[2], (int)$dateParts[3], (int)$dateParts[1]) || (isset($dateParts[4]) && (int)$dateParts[4] > 23)) api_reply(400, false, 'Invalid ' . $key . ' filter.', null, 'VALIDATION_ERROR');
        if (strlen($value) === 10) $value .= $key === 'date_from' ? ' 00:00:00' : ' 23:59:59';
        $where[] = 'src.`Date` ' . $op . ' ?'; $types .= 's'; $params[] = $value;
    }
    if ($resource === 'falls' && isset($input['status']) && $input['status'] !== '') {
        $allowed = array('pending','failed','sent','reset');
        if (!in_array($input['status'], $allowed, true)) api_reply(400, false, 'Invalid status filter.', null, 'VALIDATION_ERROR');
        $where[] = 'alarm.status = ?'; $types .= 's'; $params[] = (string)$input['status'];
    }
    if ($resource === 'falls' && isset($input['event_uuid']) && $input['event_uuid'] !== '') {
        if (!preg_match('/^[0-9a-f]{8}-[0-9a-f]{4}-[1-5][0-9a-f]{3}-[89ab][0-9a-f]{3}-[0-9a-f]{12}$/i', (string)$input['event_uuid'])) api_reply(400, false, 'Invalid event_uuid filter.', null, 'VALIDATION_ERROR');
        $where[] = 'alarm.event_uuid = ?'; $types .= 's'; $params[] = (string)$input['event_uuid'];
    }
    return array(implode(' AND ', $where), $types, $params);
}

function api_external_list($resource, $client)
{
    $db = api_db();
    $page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
    $perPage = isset($_GET['per_page']) ? (int)$_GET['per_page'] : 50;
    if ($page < 1 || $perPage < 1 || $perPage > 100) api_reply(400, false, 'page must be positive and per_page must be between 1 and 100.', null, 'VALIDATION_ERROR');
    $base = array(
        'buildings' => array('SELECT b.id,b.id AS building_id,b.building_name,b.building_name AS name FROM buildings b JOIN api_client_buildings cb ON cb.building_id=b.id', 'b.is_active=1'),
        'floors' => array('SELECT f.id,f.id AS floor_id,f.building_id,f.floor_name,f.floor_name AS name,f.floor_number,b.building_name FROM floors f JOIN buildings b ON b.id=f.building_id JOIN api_client_buildings cb ON cb.building_id=b.id', 'f.is_active=1 AND b.is_active=1'),
        'rooms' => array('SELECT r.id,r.id AS room_id,b.id AS building_id,b.building_name,f.id AS floor_id,f.floor_name,f.floor_number,r.room_name,r.room_name AS name,r.room_number AS room_no,r.room_number FROM rooms r JOIN floors f ON f.id=r.floor_id JOIN buildings b ON b.id=f.building_id JOIN api_client_buildings cb ON cb.building_id=b.id', 'r.is_active=1 AND f.is_active=1 AND b.is_active=1'),
        'steps' => array('SELECT d.id AS device_id,d.device_name,a.room_id,r.room_name,r.room_number AS room_no,r.room_number,f.id AS floor_id,f.floor_name,f.floor_number,b.id AS building_id,b.building_name,src.`Date` AS recorded_at,src.`step` AS step_count FROM `step` src JOIN devices d ON d.device_name=src.Device JOIN device_room_assignments a ON a.device_id=d.id AND a.assigned_at<=src.`Date` AND (a.unassigned_at IS NULL OR src.`Date`<a.unassigned_at) JOIN rooms r ON r.id=a.room_id JOIN floors f ON f.id=r.floor_id JOIN buildings b ON b.id=f.building_id JOIN api_client_buildings cb ON cb.building_id=b.id', 'd.is_active=1 AND r.is_active=1 AND f.is_active=1 AND b.is_active=1'),
        'falls' => array('SELECT alarm.event_uuid,d.id AS device_id,d.device_name,a.room_id,r.room_name,r.room_number AS room_no,r.room_number,f.id AS floor_id,f.floor_name,f.floor_number,b.id AS building_id,b.building_name,src.`Date` AS detected_at,COALESCE(alarm.status,\'unknown\') AS alarm_status FROM `fall` src JOIN devices d ON d.device_name=src.Device JOIN device_room_assignments a ON a.device_id=d.id AND a.assigned_at<=src.`Date` AND (a.unassigned_at IS NULL OR src.`Date`<a.unassigned_at) JOIN rooms r ON r.id=a.room_id JOIN floors f ON f.id=r.floor_id JOIN buildings b ON b.id=f.building_id JOIN api_client_buildings cb ON cb.building_id=b.id LEFT JOIN fall_alarms alarm ON alarm.device_name=src.Device AND alarm.detected_at=src.`Date`', 'src.`Fall`=1 AND d.is_active=1 AND r.is_active=1 AND f.is_active=1 AND b.is_active=1')
    );
    list($from, $initialWhere) = $base[$resource];
    $params = array(); $types = '';
    if ($resource === 'buildings' || $resource === 'floors' || $resource === 'rooms') {
        $where = array('cb.api_client_id=?', $initialWhere); $types = 'i'; $params[] = (int)$client['api_client_id'];
        foreach (array('building_id'=>'b.id','floor_id'=>'f.id') as $key=>$column) if (isset($_GET[$key]) && $_GET[$key] !== '') { if(!ctype_digit((string)$_GET[$key])||(int)$_GET[$key]<1)api_reply(400,false,'Invalid '.$key.' filter.',null,'VALIDATION_ERROR');$where[]=$column.'=?';$types.='i';$params[]=(int)$_GET[$key]; }
        if (isset($_GET['q']) && $_GET['q'] !== '') { $where[] = ($resource==='buildings'?'b.building_name':($resource==='floors'?'f.floor_name':'r.room_name')) . ' LIKE ?'; $types.='s';$params[]='%'.substr(trim((string)$_GET['q']),0,100).'%'; }
        $whereSql = implode(' AND ', $where);
    } else {
        list($whereSql, $types, $params) = api_external_filters($resource, (int)$client['api_client_id'], $_GET);
        $whereSql = $initialWhere . ' AND ' . $whereSql;
    }
    $countRows = api_external_query($db, 'SELECT COUNT(*) AS total ' . substr($from, strpos($from, ' FROM ')) . ' WHERE ' . $whereSql, $types, $params);
    $total = (int)$countRows[0]['total'];
    $limit = $perPage; $offset = ($page - 1) * $perPage;
    $rows = api_external_query($db, $from . ' WHERE ' . $whereSql . ' ORDER BY ' . ($resource === 'buildings' ? 'b.building_name' : ($resource === 'floors' ? 'b.building_name,f.floor_number' : ($resource === 'rooms' ? 'b.building_name,f.floor_number,r.room_number' : 'src.`Date` DESC'))) . ' LIMIT ? OFFSET ?', $types . 'ii', array_merge($params, array($limit, $offset)));
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode(array('success'=>true,'message'=>'Data retrieved.','data'=>$rows,'pagination'=>array('page'=>$page,'per_page'=>$perPage,'total'=>$total,'has_more'=>($offset + count($rows)) < $total)));
    exit;
}
