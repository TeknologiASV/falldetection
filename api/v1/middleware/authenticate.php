<?php
require_once __DIR__ . '/../services/Api.php';
function api_authenticate()
{
    $header = api_authorization();
    if (!preg_match('/^Bearer\s+([A-Za-z0-9_-]+)$/i', $header, $match)) api_reply(401, false, 'Bearer token required.', null, 'UNAUTHENTICATED');
    $hash = hash('sha256', $match[1]);
    $db = api_db();
    $stmt = $db->prepare("SELECT t.id AS token_id, c.id AS id, c.id AS client_id, c.id AS api_client_id, c.device_id, d.device_name FROM api_access_tokens t JOIN api_clients c ON c.id=t.api_client_id LEFT JOIN devices d ON d.id=c.device_id WHERE t.token_hash=? AND t.revoked_at IS NULL AND t.expires_at>NOW() AND c.status='active' AND (c.device_id IS NULL OR d.is_active=1) LIMIT 1");
    if (!$stmt) api_reply(500, false, 'Authentication service unavailable.', null, 'INTERNAL_ERROR');
    $stmt->bind_param('s', $hash);
    $stmt->execute();
    $client = $stmt->get_result()->fetch_assoc();
    $stmt->close();
    if (!$client) api_reply(401, false, 'Access token is invalid, expired, or revoked.', null, 'UNAUTHENTICATED');
    $touch = $db->prepare('UPDATE api_access_tokens SET last_used_at=NOW() WHERE id=?');
    if ($touch) { $touch->bind_param('i', $client['token_id']); $touch->execute(); $touch->close(); }
    return $client;
}
