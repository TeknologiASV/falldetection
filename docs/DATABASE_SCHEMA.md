# MVP Database Schema

The supplied `database/u782565293_fall_detection.sql` defines the existing monitoring tables `devices`, `fall`, `fall_alarms`, `pointCloud`, and `step`. Their existing schemas are not changed by the MVP migration. The device key is `BIGINT UNSIGNED`; monitoring data identifies devices by their existing `Device` string.

The PHP application already expects `users.id`, `name`, `username`, `password`, and `salt`. The monitoring dump does not include `users`, and the live table could not be reached for inspection. `database/users.sql` is only for a fresh installation.

`database/mvp_migration.sql` adds/maps `users.role` (`sadmin`, `admin`, `user`) and `users.is_active`, seeds `sadmin` if absent, and creates:

- `buildings` → `floors` → `rooms`.
- `device_room_assignments`, with `assigned_at` and `unassigned_at` history. A device's current assignment is the row with `unassigned_at IS NULL`.

The external integration API adds `api_client_buildings` to grant each API client explicit building scope, nullable `api_clients.device_id` for clients that are consumers rather than device ingestors, and `api_clients.organization_name`. Existing clients are backfilled from current device-room assignments where present; no grant is inferred for an unassigned device. `fall_alarms` gains external reset attribution/reference fields. `api_notification_events` plus insert/update triggers provide a durable cursor-based event outbox for fall detection and reset events. See `api/v1/database/external_integration_migration.sql`; apply only after both migrations above and the API schema migration.

The migration leaves fall, step, point-cloud, alarm, device, and existing user records in place. Existing role mapping is documented in SQL: `normal` and unknown roles map to least-privilege `user`; `admin` remains `admin`; recognized super-admin values map to `sadmin`. Review this mapping against the live users export before applying.
