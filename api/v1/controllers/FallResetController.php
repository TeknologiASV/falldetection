<?php
require_once __DIR__ . '/../services/Api.php';
function api_fall_reset($client, $eventUuid)
{
    api_require_method('POST');
    if (!preg_match('/^[0-9a-f]{8}-[0-9a-f]{4}-[1-5][0-9a-f]{3}-[89ab][0-9a-f]{3}-[0-9a-f]{12}$/i', $eventUuid)) api_reply(400,false,'A valid event UUID is required.',null,'VALIDATION_ERROR');
    $body=api_json(); $reason=isset($body['reset_reason'])?trim((string)$body['reset_reason']):''; $externalReference=isset($body['external_reference'])?trim((string)$body['external_reference']):'';
    if(strlen($reason)>255||strlen($externalReference)>100)api_reply(422,false,'reset_reason must be at most 255 characters and external_reference at most 100 characters.',null,'VALIDATION_ERROR');
    $db=api_db();
    if(!$db->begin_transaction())api_reply(500,false,'Could not process alarm reset.',null,'INTERNAL_ERROR');
    $stmt=$db->prepare("SELECT a.id,a.event_uuid,a.device_name,a.detected_at,a.status,a.reset_at,a.reset_reason,d.id AS device_id,r.id AS room_id,b.id AS building_id FROM fall_alarms a JOIN devices d ON d.device_name=a.device_name JOIN device_room_assignments dra ON dra.device_id=d.id AND dra.assigned_at<=a.detected_at AND (dra.unassigned_at IS NULL OR a.detected_at<dra.unassigned_at) JOIN rooms r ON r.id=dra.room_id JOIN floors f ON f.id=r.floor_id JOIN buildings b ON b.id=f.building_id JOIN api_client_buildings cb ON cb.building_id=b.id WHERE a.event_uuid=? AND cb.api_client_id=? LIMIT 1 FOR UPDATE");
    if(!$stmt){$db->rollback();api_reply(500,false,'Could not process alarm reset.',null,'INTERNAL_ERROR');}
    $stmt->bind_param('si',$eventUuid,$client['api_client_id']);
    if(!$stmt->execute()){$stmt->close();$db->rollback();api_reply(500,false,'Could not process alarm reset.',null,'INTERNAL_ERROR');}
    $alarm=$stmt->get_result()->fetch_assoc();$stmt->close();
    if(!$alarm){$db->rollback();$exists=$db->prepare('SELECT event_uuid FROM fall_alarms WHERE event_uuid=?');$exists->bind_param('s',$eventUuid);$exists->execute();$found=(bool)$exists->get_result()->fetch_assoc();$exists->close();api_reply($found?403:404,false,$found?'This client is not authorized to reset this alarm.':'Fall alarm not found.',null,$found?'FORBIDDEN':'NOT_FOUND');}
    if($alarm['status']==='reset'){$db->commit();api_reply(200,true,'Fall alarm was already reset.',array('event_uuid'=>$eventUuid,'alarm_status'=>'reset','reset_at'=>$alarm['reset_at']));}
    $update=$db->prepare("UPDATE fall_alarms SET status='reset',reset_at=NOW(),reset_reason=?,reset_by_api_client_id=?,external_reference=? WHERE id=? AND status<>'reset'");
    if(!$update){$db->rollback();api_reply(500,false,'Could not process alarm reset.',null,'INTERNAL_ERROR');}
    $update->bind_param('sisi',$reason,$client['api_client_id'],$externalReference,$alarm['id']);
    if(!$update->execute()){$update->close();$db->rollback();api_reply(500,false,'Could not process alarm reset.',null,'INTERNAL_ERROR');}
    $update->close();
    if(!$db->commit()){$db->rollback();api_reply(500,false,'Could not process alarm reset.',null,'INTERNAL_ERROR');}
    api_reply(200,true,'Fall alarm reset successfully.',array('event_uuid'=>$eventUuid,'alarm_status'=>'reset','reset_at'=>date('Y-m-d H:i:s')));
}
