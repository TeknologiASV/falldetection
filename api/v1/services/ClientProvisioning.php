<?php
/** Shared one-time API client credential provisioning for CLI and SAdmin UI. */
function api_client_new_credentials()
{
    return array(
        'client_id' => 'fd_' . bin2hex(random_bytes(12)),
        'client_secret' => bin2hex(random_bytes(32))
    );
}

function api_client_create($db, $deviceId, $name)
{
    $credentials = api_client_new_credentials();
    $hash = password_hash($credentials['client_secret'], PASSWORD_DEFAULT);
    $stmt = $db->prepare("INSERT INTO api_clients (client_id,client_secret_hash,device_id,client_name,status) VALUES (?,?,?,?,'active')");
    if (!$stmt) throw new RuntimeException('Could not prepare client registration.');
    $stmt->bind_param('ssis', $credentials['client_id'], $hash, $deviceId, $name);
    if (!$stmt->execute()) { $stmt->close(); throw new RuntimeException('Could not register client.'); }
    $credentials['id'] = (int)$stmt->insert_id;
    $stmt->close();
    return $credentials;
}

function api_client_rotate($db, $id)
{
    $credentials = api_client_new_credentials();
    $hash = password_hash($credentials['client_secret'], PASSWORD_DEFAULT);
    $db->begin_transaction();
    try {
        $stmt = $db->prepare('UPDATE api_clients SET client_id=?,client_secret_hash=?,updated_at=NOW() WHERE id=?');
        if (!$stmt) throw new RuntimeException('Could not prepare credential rotation.');
        $stmt->bind_param('ssi', $credentials['client_id'], $hash, $id);
        if (!$stmt->execute() || $stmt->affected_rows !== 1) { $stmt->close(); throw new RuntimeException('Client not found.'); }
        $stmt->close();
        $stmt = $db->prepare('UPDATE api_access_tokens SET revoked_at=COALESCE(revoked_at,NOW()) WHERE api_client_id=?');
        if (!$stmt) throw new RuntimeException('Could not prepare token revocation.');
        $stmt->bind_param('i', $id);
        if (!$stmt->execute()) { $stmt->close(); throw new RuntimeException('Could not revoke existing tokens.'); }
        $stmt->close();
        $db->commit();
    } catch (Throwable $e) {
        $db->rollback();
        throw $e;
    }
    $credentials['id'] = (int)$id;
    return $credentials;
}
