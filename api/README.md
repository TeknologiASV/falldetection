# Fall Detection API v1

## Existing architecture and choices

This API is an additive PHP 7.2-compatible endpoint set over the existing `mysqli`/MariaDB application. The existing `step`, `fall`, and `pointCloud` tables identify devices by `Device` (the registered `devices.device_name`). Falls create a `fall` row and a unique `fall_alarms` row in one transaction. Activities have no legacy table, so the migration adds `api_activity_events` for the activity label and original JSON payload while inserting each x/y/z point into `pointCloud`. The repository contains no Python client, WebSocket server, Socket.IO runtime, or notification provider. The dashboard therefore polls pending DB alarms every five seconds; MariaDB remains authoritative.

Apply `api/v1/database/api_migration.sql` once to the existing database before using the API. It adds the client/token and activity tables and reset metadata columns; it does not remove or rewrite existing records. Configure Apache `mod_rewrite` and allow `.htaccess` overrides for `/api/v1/` routes.

## Client registration

SAdmin can register clients from **API Management → API Clients** in the dashboard. Choose an active device; the generated secret is shown once and should be stored in a protected integration configuration. The screen supports status changes, token revocation, details, and credential rotation.

The CLI remains available for maintenance and uses the same provisioning service. Find IDs in the existing `devices` table:

```sh
php api/v1/bin/create_client.php 1 raspberry-pi-1
```

Disabling a client revokes its existing tokens and prevents client-secret authentication. Enabling it allows new authentication; revoked tokens stay revoked. Credential rotation changes both the client ID and secret on the existing client record and revokes all of its tokens. The plaintext secret cannot be retrieved after the one-time display. The current schema supports one device per client and has no organization or description fields; multi-device access would need a separate client-device permission mapping.

## Base URL and authentication

Base URL: `https://your-domain.com/api/v1`. All bodies are JSON. Get a one-hour bearer token:

```http
POST /auth/token
Content-Type: application/json
```

```json
{"client_id":"fd_…","client_secret":"one-time-shown-secret"}
```

Token success returns `data.access_token`, `data.token_type` (`Bearer`), and `data.expires_in`. Send `Authorization: Bearer ACCESS_TOKEN` on protected routes. Token and client secrets are stored only as hashes. A client is restricted to its mapped device; request-supplied device IDs are ignored.

## Endpoints

| Method/path | Request | Result |
|---|---|---|
| `POST /auth/token` | `client_id`, `client_secret` | Bearer access token |
| `POST /steps` | `recorded_at`, nonnegative integer `step_count` | Insert into legacy `step` |
| `POST /falls` | RFC 4122 `event_uuid`, `detected_at`, optional `confidence` | Transactional `fall` and pending `fall_alarms` records; duplicate UUID returns 409 |
| `POST /falls/reset` | `event_uuid`, optional `reset_reason` | Owner device resets its alarm; idempotent; retains original fall |
| `POST /activities` | `recorded_at`, optional `activity`, optional `point_cloud.points` array of `{x,y,z}` | Original payload/activity and normalized points stored |
| `GET /devices/me` | — | Authenticated device identity |
| `GET /devices/status` | — | Latest step/fall/point-cloud timestamps |
| `GET /notifications` | — | Up to 100 pending or failed alarms for the authenticated device |

Example step body: `{"recorded_at":"2026-12-27T22:30:00+08:00","step_count":1250}`

Example fall body: `{"event_uuid":"8c6dc8bc-5fc5-4c79-a31c-4f817e59dd46","detected_at":"2026-12-27T22:30:00+08:00","confidence":0.95}`. Confidence is accepted as metadata by clients but the legacy fall schema has nowhere to store it, so the API does not persist it.

Example activity body: `{"recorded_at":"2026-12-27T22:30:00+08:00","activity":"walking","point_cloud":{"points":[{"x":0.1,"y":1.2,"z":0.3}]}}`. The endpoint accepts up to 10,000 points and 5 MiB per request. A point-cloud list may be omitted if only activity data is being recorded.

Success bodies use `success`, `message`, and optional `data`; errors add `error_code`. Status codes include 200 (success), 201 (created), 400 (malformed JSON), 401 (invalid credentials/token), 403 (cross-device access), 404 (missing resource/route), 409 (duplicate/conflict), 413 (oversized body), 422 (validation), and 500 (server failure). SQL details are written only to server logs.

## Dashboard notification delivery

`php/dashboard.php` polls the session-protected `php/api_fall_notifications.php` endpoint every five seconds while the dashboard is open and shows newly seen pending alarms with the existing Toastr library. On reconnect, pending alarms remain queryable. Devices can independently poll `GET /notifications`. No WebSocket service was found or added, so no separate daemon/deployment is required. Existing `trigger_alarm.php` remains a separate notification-processing endpoint; no provider is configured, and this API does not claim external delivery.

## Raspberry Pi client behavior

The repository has no Python ingestion source to update. A compatible client should request a token with the provisioned credentials, cache it until shortly before `expires_in`, and retry authentication on 401. Use connect/read timeouts and bounded backoff on network/5xx failures. Persist queued records locally until a 2xx response. Generate one event UUID per detected fall and reuse it for all retries; a 409 duplicate means the first submission already exists. Do not write alarm status fields directly.

## Migration and deployment notes

The API uses existing PHP database configuration from `php/db_connect.php`. Run the migration once and verify the Apache rewrite configuration. No provider or WebSocket credentials are required. A dashboard user must already be logged in to receive browser polling results. The API has a 5 MiB body cap and a 10,000-point batch cap.
