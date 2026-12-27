<?php
require_once __DIR__ . '/Api.php';
function api_issue_access_token($clientId)
{
    $db=api_db();$plain=bin2hex(random_bytes(32));$hash=hash('sha256',$plain);
    $stmt=$db->prepare('INSERT INTO api_access_tokens (api_client_id,token_hash,expires_at) VALUES (?,?,DATE_ADD(NOW(), INTERVAL 3600 SECOND))');
    if(!$stmt)api_reply(500,false,'Could not create access token.',null,'INTERNAL_ERROR');
    $stmt->bind_param('is',$clientId,$hash);
    if(!$stmt->execute()){$stmt->close();api_reply(500,false,'Could not create access token.',null,'INTERNAL_ERROR');}
    $stmt->close();$touch=$db->prepare('UPDATE api_clients SET last_used_at=NOW() WHERE id=?');
    if($touch){$touch->bind_param('i',$clientId);$touch->execute();$touch->close();}
    return array('access_token'=>$plain,'token_type'=>'Bearer','expires_in'=>API_TOKEN_TTL);
}
