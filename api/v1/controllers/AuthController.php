<?php
require_once __DIR__ . '/../services/TokenService.php';
function api_auth_token()
{
    api_require_method('POST');$body=api_json();
    $cid=isset($body['client_id'])?trim((string)$body['client_id']):'';$secret=isset($body['client_secret'])?(string)$body['client_secret']:'';
    if($cid===''||$secret==='')api_reply(422,false,'client_id and client_secret are required.',null,'VALIDATION_ERROR');
    $db=api_db();$stmt=$db->prepare("SELECT id,client_secret_hash FROM api_clients WHERE client_id=? AND status='active' LIMIT 1");
    if(!$stmt)api_reply(500,false,'Authentication service unavailable.',null,'INTERNAL_ERROR');
    $stmt->bind_param('s',$cid);$stmt->execute();$client=$stmt->get_result()->fetch_assoc();$stmt->close();
    if(!$client||!password_verify($secret,$client['client_secret_hash']))api_reply(401,false,'Invalid client credentials.',null,'INVALID_CLIENT');
    api_reply(200,true,'Access token created.',api_issue_access_token((int)$client['id']));
}
