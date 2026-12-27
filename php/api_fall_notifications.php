<?php
require_once __DIR__ . '/auth.php';
auth_require_login(true);
require_once __DIR__ . '/db_connect.php';
header('Content-Type: application/json; charset=utf-8');
$stmt=$db->prepare("SELECT event_uuid,device_name,detected_at,status FROM fall_alarms WHERE status='pending' ORDER BY detected_at DESC LIMIT 50");
if(!$stmt){http_response_code(500);echo json_encode(array('success'=>false,'message'=>'Could not load notifications.'));exit;}
$stmt->execute();$result=$stmt->get_result();$alarms=array();while($row=$result->fetch_assoc())$alarms[]=$row;$stmt->close();
echo json_encode(array('success'=>true,'data'=>array('alarms'=>$alarms)));
