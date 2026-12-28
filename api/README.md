# Fall Detection External Integration API v1

The Fall Detection platform is the data provider. Authorized external systems retrieve the platform’s building, room, step and fall data, receive durable fall-event notifications, and may reset alarms within their assigned building scope.

## Deployment and migrations

The API uses the existing PHP `mysqli` connection and MariaDB database. Apply migrations in this order:

1. `database/mvp_migration.sql` for buildings, floors, rooms and device assignment history.
2. `api/v1/database/api_migration.sql` for API credentials, tokens and alarm reset fields.
3. `api/v1/database/external_integration_migration.sql` for organization data, client building grants, reset attribution and the event outbox/triggers.

Review and back up the database before applying these one-time migrations. The external integration migration preserves existing client rows, makes their legacy `device_id` optional, and backfills each client’s current assigned building. A legacy client whose device has no active room assignment receives no building grant; SAdmin must assign its permitted buildings. It does not grant all buildings by default.

The current project references a Hostinger-style external database configuration, but the repository cannot identify the deployed hosting tier. Hostinger documents that Web and Cloud plans do not accept inbound WebSockets and limit a request to 120 seconds; a VPS is needed for an always-running WebSocket service or worker ([Hostinger Node.js limits](https://www.hostinger.com/support/hostinger-node-js-limits-for-web-and-cloud-plans/), [Hostinger connectivity support](https://www.hostinger.com/support/which-web-standards-and-connectivity-features-are-supported-at-hostinger/)). This implementation does **not** claim WebSocket support. Use the authenticated cursor-based polling endpoint below. Deploying actual WebSockets requires a VPS or another persistent service and an additional tested publisher/consumer deployment.

## External client setup

SAdmin creates a client in **API Management → API Clients**, enters its name and organisation, and assigns one or more permitted buildings. The Client Secret is displayed once. Secrets use the same `password_hash` mechanism as the existing API, and bearer token values are stored only as SHA-256 hashes. Clients without building grants can authenticate but cannot retrieve location-scoped data.

Clients are scoped through `api_client_buildings`. Building grants scope buildings, floors, rooms, and records for devices assigned to those rooms at the record timestamp. Historical device-room assignment intervals are honored. Each device has at most one assignment at a given time under the existing room-management behavior.

Legacy API clients retain their device scope and their existing ingestion routes. New building-scoped clients have no device assignment and cannot use device ingestion routes. External integrations should use the read API and reset operation below.

## Authentication

Base URL: `https://your-domain.com/api/v1`

Request a one-hour bearer token:

```http
POST /auth/token
Content-Type: application/json
```

```json
{"client_id":"external_company_001","client_secret":"one-time-issued-secret"}
```

Successful responses contain `data.access_token`, `data.token_type` (`Bearer`) and `data.expires_in`. Add `Authorization: Bearer ACCESS_TOKEN` to protected requests. Expired/revoked tokens and disabled clients are rejected on every request. Disable and credential rotation revoke existing tokens.

## Retrieve data

All list endpoints return `success`, `message`, a `data` array, and root-level `pagination` fields: `page`, `per_page`, `total`, `has_more`. `per_page` defaults to 50 and is limited to 100. Dates use `YYYY-MM-DD` or `YYYY-MM-DD HH:MM:SS`; the day-only `date_to` includes the full day.

| Method/path | Purpose and filters |
|---|---|
| `GET /buildings` | Authorized active buildings; optional `q`, `page`, `per_page` |
| `GET /floors` | Authorized active floors; optional `building_id`, `q`, `page`, `per_page` |
| `GET /rooms` | Authorized active rooms; optional `building_id`, `floor_id`, `q`, `page`, `per_page` |
| `GET /steps` | Existing raw rows in `step`; optional `building_id`, `floor_id`, `room_id`, numeric `device_id`, `device_name`, `date_from`, `date_to`, `page`, `per_page` |
| `GET /falls` | Existing `fall` rows with matching alarm info; same scope/date filters plus `status` and `event_uuid` |

Master-data responses provide explicit identifier and display fields while keeping the existing concise aliases (`id`/`name`) for compatibility. Room records include `room_id`, `room_name`, and `room_no`; floor and room records also include their parent IDs and names. Step, fall, and event records include `building_id`/`building_name`, `floor_id`/`floor_name`/`floor_number`, and `room_id`/`room_name`/`room_no`. The API's `room_no` maps to the database's `room_number` column; `room_number` is also included in JSON responses.

Step rows are returned as stored (`step_count` per source row); the API does not alter the dashboard’s aggregation/calculation. Records without a device-room assignment matching their recorded timestamp cannot be attributed to a building and are not exposed through the scoped steps/falls API. Falls preserve the UUID/status from the matching `fall_alarms` row; when no matching alarm exists, `event_uuid` is null and status is `unknown`.

Example:

```http
GET /steps?room_id=10&date_from=2026-12-01&date_to=2026-12-27&page=1&per_page=50
Authorization: Bearer ACCESS_TOKEN
```

## Fall notifications and reconnect

No persistent WebSocket server is included. Poll the durable outbox endpoint every few seconds:

```http
GET /events?after_id=0&limit=100
Authorization: Bearer ACCESS_TOKEN
```

The response contains ordered `fall.detected` and `fall.reset` events, an `id` cursor, and `next_after_id`. Store the cursor durably after processing events and request again with that cursor after reconnecting. Deduplicate by `(event,event_uuid)` in the consumer. Event rows are created by MariaDB triggers when a pending alarm is inserted or an alarm transitions to reset, so event creation participates in the same database transaction as the alarm update. The outbox is the source for polling; no successful socket delivery is claimed.

Example event:

```json
{"id":42,"event":"fall.detected","data":{"event_uuid":"existing-uuid","device_id":"fall-detection-pi1","building_id":1,"floor_id":2,"room_id":10,"detected_at":"2026-12-27 22:30:00","alarm_status":"pending"}}
```

## Reset a fall alarm

```http
POST /falls/{event_uuid}/reset
Authorization: Bearer ACCESS_TOKEN
Content-Type: application/json
```

```json
{"reset_reason":"Incident handled by monitoring team","external_reference":"INC-2026-001"}
```

The client must hold a grant for the building assigned to the alarm’s device at the fall timestamp. The update is transactional and preserves the original `fall` row. It stores reset time, reason, external reference and the API client ID. Repeating a reset is idempotent. Only a committed transition to `reset` produces a `fall.reset` outbox event.

## Legacy device routes

For backwards compatibility, existing device-scoped API clients can continue using `POST /steps`, `POST /falls`, `POST /activities`, `GET /devices/me`, `GET /devices/status`, `GET /notifications`, and `POST /falls/reset`. New company clients do not receive a device scope and are rejected from those routes. Do not use the ingestion routes as the external consumer integration flow.

## SAdmin client management

Only SAdmin can create/manage API clients and assign authorized buildings. Admin and User cannot load the screen or its backend actions. Changing building grants takes effect on subsequent requests. A client is limited to its assigned buildings; there is no organization-wide wildcard access.

Postman collection: `api/postman/Fall-Detection-API.postman_collection.json`.
