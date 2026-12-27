<?php
require_once __DIR__ . '/services/Api.php';
require_once __DIR__ . '/middleware/authenticate.php';
date_default_timezone_set(API_TIMEZONE);
$path = parse_url(isset($_SERVER['REQUEST_URI']) ? $_SERVER['REQUEST_URI'] : '/', PHP_URL_PATH);
$path = preg_replace('#^.*?/api/v1#', '', $path);
$path = '/' . trim($path, '/');
$method = strtoupper(isset($_SERVER['REQUEST_METHOD']) ? $_SERVER['REQUEST_METHOD'] : 'GET');
$db = null;

if ($path === '/auth/token') {
    api_require_method('POST'); $body = api_json();
    $cid = isset($body['client_id']) ? trim((string)$body['client_id']) : '';
    $secret = isset($body['client_secret']) ? (string)$body['client_secret'] : '';
    if ($cid === '' || $secret === '') api_reply(422, false, 'client_id and client_secret are required.', null, 'VALIDATION_ERROR');
    $db = api_db();
    $stmt = $db->prepare("SELECT id, client_secret_hash FROM api_clients WHERE client_id=? AND status='active' LIMIT 1");
    $stmt->bind_param('s', $cid); $stmt->execute(); $client = $stmt->get_result()->fetch_assoc(); $stmt->close();
    if (!$client || !password_verify($secret, $client['client_secret_hash'])) api_reply(401, false, 'Invalid client credentials.', null, 'INVALID_CLIENT');
    $token = bin2hex(random_bytes(32)); $hash = hash('sha256', $token);
    $stmt = $db->prepare('INSERT INTO api_access_tokens (api_client_id,token_hash,expires_at) VALUES (?,?,DATE_ADD(NOW(), INTERVAL 3600 SECOND))');
    $stmt->bind_param('is', $client['id'], $hash);
    if (!$stmt->execute()) api_reply(500, false, 'Could not create access token.', null, 'INTERNAL_ERROR');
    $stmt->close();
    $touch = $db->prepare('UPDATE api_clients SET last_used_at=NOW() WHERE id=?'); $touch->bind_param('i', $client['id']); $touch->execute(); $touch->close();
    api_reply(200, true, 'Access token created.', array('access_token'=>$token,'token_type'=>'Bearer','expires_in'=>API_TOKEN_TTL));
}

if ($path === '/devices/me' || $path === '/devices/status') {
    api_require_method('GET'); $client=api_authenticate();
    if ($path === '/devices/me') api_reply(200,true,'Device loaded.',array('device_id'=>(int)$client['device_id'],'device_name'=>$client['device_name']));
    $stmt=api_db()->prepare('SELECT (SELECT MAX(`Date`) FROM step WHERE Device=?) AS last_step, (SELECT MAX(`Date`) FROM fall WHERE Device=?) AS last_fall, (SELECT MAX(`Date`) FROM pointCloud WHERE Device=?) AS last_point_cloud');
    $stmt->bind_param('sss',$client['device_name'],$client['device_name'],$client['device_name']); $stmt->execute(); $status=$stmt->get_result()->fetch_assoc(); $stmt->close();
    $status['device_id']=(int)$client['device_id']; $status['device_name']=$client['device_name'];
    api_reply(200,true,'Device status loaded.',$status);
}

$client = api_authenticate();
if ($path === '/steps') {
    api_require_method('POST'); $body=api_json(); $count=isset($body['step_count'])?$body['step_count']:null; $date=api_datetime(isset($body['recorded_at'])?$body['recorded_at']:null);
    if (!is_int($count) || $count<0 || $count>2147483647 || !$date) api_reply(422,false,'step_count must be a nonnegative integer and recorded_at a valid timestamp.',null,'VALIDATION_ERROR');
    $stmt=api_db()->prepare('INSERT INTO `step` (`Date`,`step`,`Device`) VALUES (?,?,?)'); $stmt->bind_param('sis',$date,$count,$client['device_name']);
    if(!$stmt->execute()) api_reply(500,false,'Could not record steps.',null,'INTERNAL_ERROR'); $id=$stmt->insert_id; $stmt->close();
    api_reply(201,true,'Steps recorded successfully.',array('id'=>(int)$id));
}
if ($path === '/falls') {
    api_require_method('POST'); $body=api_json(); $uuid=isset($body['event_uuid'])?trim((string)$body['event_uuid']):''; $date=api_datetime(isset($body['detected_at'])?$body['detected_at']:null);
    if(!preg_match('/^[0-9a-f]{8}-[0-9a-f]{4}-[1-5][0-9a-f]{3}-[89ab][0-9a-f]{3}-[0-9a-f]{12}$/i',$uuid)||!$date) api_reply(422,false,'A valid event_uuid and detected_at are required.',null,'VALIDATION_ERROR');
    $db=api_db(); $db->begin_transaction();
    try {
        $exists=$db->prepare('SELECT id FROM fall_alarms WHERE event_uuid=? LIMIT 1'); $exists->bind_param('s',$uuid); $exists->execute(); $old=$exists->get_result()->fetch_assoc(); $exists->close();
        if($old){$db->rollback();api_reply(409,false,'Fall event UUID already exists.',array('event_uuid'=>$uuid),'DUPLICATE_EVENT');}
        $fall=$db->prepare('INSERT INTO `fall` (`Date`,`Fall`,`Device`) VALUES (?,1,?)'); $fall->bind_param('ss',$date,$client['device_name']);
        if(!$fall->execute()) throw new Exception('fall insert failed'); $fallId=$fall->insert_id; $fall->close();
        $alarm=$db->prepare("INSERT INTO fall_alarms (event_uuid,device_name,detected_at,status) VALUES (?,?,?,'pending')"); $alarm->bind_param('sss',$uuid,$client['device_name'],$date);
        if(!$alarm->execute()) throw new Exception('alarm insert failed'); $alarmId=$alarm->insert_id; $alarm->close(); $db->commit();
        api_reply(201,true,'Fall event recorded.',array('event_uuid'=>$uuid,'fall_id'=>(int)$fallId,'alarm_id'=>(int)$alarmId,'status'=>'pending'));
    } catch(Throwable $e){$db->rollback();error_log('API fall insert: '.$e->getMessage());api_reply(500,false,'Could not record fall event.',null,'INTERNAL_ERROR');}
}
if ($path === '/falls/reset') {
    api_require_method('POST'); $body=api_json(); $uuid=isset($body['event_uuid'])?trim((string)$body['event_uuid']):''; $reason=isset($body['reset_reason'])?trim((string)$body['reset_reason']):'';
    if(!preg_match('/^[0-9a-f-]{36}$/i',$uuid)||strlen($reason)>255) api_reply(422,false,'A valid event_uuid and reset_reason (maximum 255 characters) are required.',null,'VALIDATION_ERROR');
    $db=api_db(); $stmt=$db->prepare('SELECT id,device_name,status FROM fall_alarms WHERE event_uuid=? LIMIT 1'); $stmt->bind_param('s',$uuid); $stmt->execute(); $alarm=$stmt->get_result()->fetch_assoc(); $stmt->close();
    if(!$alarm) api_reply(404,false,'Fall alarm not found.',null,'NOT_FOUND');
    if($alarm['device_name']!==$client['device_name']) api_reply(403,false,'This alarm belongs to another device.',null,'FORBIDDEN');
    if($alarm['status']==='reset') api_reply(200,true,'Alarm was already reset.',array('event_uuid'=>$uuid,'status'=>'reset'));
    if(!in_array($alarm['status'],array('pending','failed','sent'),true)) api_reply(409,false,'Alarm is not in a resettable state.',null,'CONFLICT');
    $stmt=$db->prepare("UPDATE fall_alarms SET status='reset', reset_at=NOW(), reset_reason=? WHERE id=?"); $stmt->bind_param('si',$reason,$alarm['id']);
    if(!$stmt->execute()) api_reply(500,false,'Could not reset alarm.',null,'INTERNAL_ERROR'); $stmt->close(); api_reply(200,true,'Alarm reset successfully.',array('event_uuid'=>$uuid,'status'=>'reset'));
}
if ($path === '/activities') {
    api_require_method('POST'); $body=api_json(); $date=api_datetime(isset($body['recorded_at'])?$body['recorded_at']:null); $activity=isset($body['activity'])?trim((string)$body['activity']):'';
    if(!$date || strlen($activity)>100 || ($activity!=='' && !preg_match('//u',$activity))) api_reply(422,false,'recorded_at and a valid activity label (maximum 100 characters) are required.',null,'VALIDATION_ERROR');
    $points=array(); if(isset($body['point_cloud'])) { if(!is_array($body['point_cloud']) || !isset($body['point_cloud']['points']) || !is_array($body['point_cloud']['points'])) api_reply(422,false,'point_cloud.points must be an array.',null,'VALIDATION_ERROR'); $points=$body['point_cloud']['points']; }
    if(count($points)>10000) api_reply(413,false,'A request may contain at most 10,000 points.',null,'PAYLOAD_TOO_LARGE');
    foreach($points as $p) if(!is_array($p)||!isset($p['x'],$p['y'],$p['z'])||!is_numeric($p['x'])||!is_numeric($p['y'])||!is_numeric($p['z'])) api_reply(422,false,'Each point must contain numeric x, y, and z values.',null,'VALIDATION_ERROR');
    $db=api_db(); $payload=json_encode($body); $db->begin_transaction();
    try {
        $stmt=$db->prepare('INSERT INTO api_activity_events (device_name,recorded_at,activity,payload_json) VALUES (?,?,?,?)'); $stmt->bind_param('ssss',$client['device_name'],$date,$activity,$payload); if(!$stmt->execute()) throw new Exception('activity insert failed'); $activityId=$stmt->insert_id; $stmt->close();
        $pointId=null; if(count($points)){ $stmt=$db->prepare('INSERT INTO pointCloud (`Date`,x_point,y_point,z_point,Device) VALUES (?,?,?,?,?)'); foreach($points as $p){$x=(float)$p['x'];$y=(float)$p['y'];$z=(float)$p['z'];$stmt->bind_param('sddds',$date,$x,$y,$z,$client['device_name']);if(!$stmt->execute())throw new Exception('point insert failed');if($pointId===null)$pointId=$stmt->insert_id;} $stmt->close(); }
        $db->commit(); api_reply(201,true,'Activity recorded.',array('id'=>(int)$activityId,'first_point_id'=>$pointId,'point_count'=>count($points)));
    } catch(Throwable $e){$db->rollback();error_log('API activity insert: '.$e->getMessage());api_reply(500,false,'Could not record activity.',null,'INTERNAL_ERROR');}
}
if ($path === '/notifications') {
    api_require_method('GET'); $stmt=api_db()->prepare("SELECT event_uuid,device_name AS device_id,detected_at,status FROM fall_alarms WHERE device_name=? AND status IN ('pending','failed') ORDER BY detected_at DESC LIMIT 100");
    $stmt->bind_param('s',$client['device_name']);$stmt->execute();$result=$stmt->get_result();$rows=array();while($row=$result->fetch_assoc())$rows[]=$row;$stmt->close();api_reply(200,true,'Notifications loaded.',array('notifications'=>$rows));
}
api_reply(404,false,'Endpoint not found.',null,'NOT_FOUND');
