<?php
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
if ($argc < 3) { fwrite(STDERR, "Usage: php create_client.php DEVICE_ID CLIENT_NAME\n"); exit(2); }
define('DB_CONNECT_JSON_ERRORS', true);
require_once dirname(__DIR__, 3) . '/php/db_connect.php';
require_once dirname(__DIR__) . '/services/ClientProvisioning.php';
$deviceId=(int)$argv[1]; $name=substr(trim($argv[2]),0,100);
if($deviceId<1||$name===''){fwrite(STDERR,"A valid device ID and client name are required.\n");exit(2);}
$check=$db->prepare('SELECT id FROM devices WHERE id=? AND is_active=1');$check->bind_param('i',$deviceId);$check->execute();$device=$check->get_result()->fetch_assoc();$check->close();
if(!$device){fwrite(STDERR,"Active device not found.\n");exit(1);}
try { $credentials=api_client_create($db,$deviceId,$name); }
catch(Throwable $e){fwrite(STDERR,"Could not register client.\n");exit(1);}
echo "Client ID: ".$credentials['client_id']."\nClient Secret: ".$credentials['client_secret']."\nStore the secret securely; it cannot be displayed again.\n";
