<?php
require_once __DIR__ . '/../services/Api.php';
function api_notifications_index($client)
{
    $after=isset($_GET['after_id'])?(string)$_GET['after_id']:'0';
    if(!ctype_digit($after))api_reply(400,false,'after_id must be a nonnegative integer.',null,'VALIDATION_ERROR');
    $limit=isset($_GET['limit'])?(int)$_GET['limit']:100;
    if($limit<1||$limit>500)api_reply(400,false,'limit must be between 1 and 500.',null,'VALIDATION_ERROR');
    $db=api_db();
    $stmt=$db->prepare('SELECT e.id,e.event_type,e.event_uuid,e.device_name,d.id AS device_id,r.id AS room_id,r.room_name,r.room_number,f.id AS floor_id,f.floor_name,f.floor_number,b.id AS building_id,b.building_name,e.occurred_at,COALESCE(a.status,\'unknown\') AS alarm_status,a.reset_at FROM api_notification_events e JOIN devices d ON d.device_name=e.device_name JOIN device_room_assignments dra ON dra.device_id=d.id AND dra.assigned_at<=e.occurred_at AND (dra.unassigned_at IS NULL OR e.occurred_at<dra.unassigned_at) JOIN rooms r ON r.id=dra.room_id JOIN floors f ON f.id=r.floor_id JOIN buildings b ON b.id=f.building_id JOIN api_client_buildings cb ON cb.building_id=b.id LEFT JOIN fall_alarms a ON a.event_uuid=e.event_uuid WHERE e.id>? AND cb.api_client_id=? AND d.is_active=1 AND r.is_active=1 AND f.is_active=1 AND b.is_active=1 ORDER BY e.id ASC LIMIT ?');
    if(!$stmt)api_reply(500,false,'Could not load notification events.',null,'INTERNAL_ERROR');
    $afterId=(int)$after;$clientId=(int)$client['api_client_id'];$stmt->bind_param('iii',$afterId,$clientId,$limit);
    if(!$stmt->execute()){$stmt->close();api_reply(500,false,'Could not load notification events.',null,'INTERNAL_ERROR');}
    $result=$stmt->get_result();$events=array();$next=$afterId;
    while($row=$result->fetch_assoc()){$next=(int)$row['id'];$events[]=array('id'=>$next,'event'=>$row['event_type'],'data'=>array('event_uuid'=>$row['event_uuid'],'device_id'=>$row['device_name'],'device_key'=>(int)$row['device_id'],'building_id'=>(int)$row['building_id'],'building_name'=>$row['building_name'],'floor_id'=>(int)$row['floor_id'],'floor_name'=>$row['floor_name'],'floor_number'=>$row['floor_number'],'room_id'=>(int)$row['room_id'],'room_name'=>$row['room_name'],'room_no'=>$row['room_number'],'device_name'=>$row['device_name'],'detected_at'=>$row['occurred_at'],'alarm_status'=>$row['alarm_status'],'reset_at'=>$row['reset_at']));}
    $stmt->close();api_reply(200,true,'Notification events loaded.',array('events'=>$events,'next_after_id'=>$next,'poll_after_seconds'=>3));
}
