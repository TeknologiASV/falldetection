# MVP Implementation Report

## Implemented

- Role values: `sadmin`, `admin`, and `user`; old `normal` session/role values normalize to `user`.
- User Management: create, search, edit, set role, activate/deactivate. Admin sees/manages only ordinary Users. SAdmin can manage all roles.
- SAdmin-only building, floor, room, and sensor pages.
- Root-level management UI pages are separated from JSON/action handlers under `php/`. All three screens use DataTables, add/edit controls, jQuery Validation, and soft-delete/restore actions.
- Sensor assignment history using `device_room_assignments`; assigning a sensor closes its previous current assignment.
- Room dashboard with building/floor headings, room cards, sensor counts, latest activity, current-day falls, and online/warning/offline status from the monitoring tables.
- Room details with assigned sensors, latest steps, and fall history.
- `database/mvp_migration.sql` adds roles/status and room/assignment tables without altering monitoring tables.
- `user_management.php`, `room_management.php`, `sensor_management.php` provide the UI; matching `php/` files provide protected handlers.

## Database status

The supplied monitoring dump omits `users`; the user directed using `database/users.sql` as the users schema. Local MariaDB was not reachable, so the migration has not been imported or database-validated. No existing data was changed.

## Key files

- `database/mvp_migration.sql`, `database/users.sql`
- `php/user_management.php`, `php/room_management.php`, `php/sensor_management.php`
- `php/dashboard.php`, `php/room_details.php`, `php/monitoring_helpers.php`
- `index.php`, `php/auth.php`, `php/login.php`
- `docs/MVP_TEST_REPORT.md`

## Limitations

- User schema and SQL execution remain unverified.
- No browser/database end-to-end testing was possible.
- Room image supports a URL/path field, not file upload.
- No room-level user scoping or full audit history is included.
