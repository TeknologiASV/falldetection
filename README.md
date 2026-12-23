# Fall Detection

A PHP and MariaDB/MySQL web application for viewing fall-detection data and sensor point clouds. The interface uses the AdminLTE 3 dashboard template.

## Features

- Sign-in, profile, and password-change pages.
- Fall and step analytics for selected date ranges.
- Point-cloud visualization using sensor coordinates.
- PHP endpoints for authentication, profile updates, analytics, and point-cloud data.

The MVP uses `sadmin`, `admin`, and `user` roles. Only SAdmin/Admin see User Management; only SAdmin sees Room and Sensor Management.

Management screens live in the web root (`user_management.php`, `room_management.php`, and `sensor_management.php`). Their JSON/action handlers live under `php/`. The screens use DataTables and jQuery Validation; delete actions deactivate records and support restoring them.

## Requirements

- Apache with PHP and the `mysqli` extension (for example, XAMPP).
- MySQL or MariaDB.
- A modern browser with JavaScript enabled.

The dashboard frontend and plugins are included in the repository. The `Dockerfile` and `docker-compose.yml` are for the AdminLTE/Node development workflow; they do not provide the PHP application runtime or database.

## Local setup

1. Place the repository in your Apache document root, such as `htdocs/falldetection`, and start Apache and MySQL/MariaDB.
2. Create a database and import [`database/u782565293_fall_detection.sql`](database/u782565293_fall_detection.sql). This dump contains device and monitoring tables, but not the `users` table required by the login and profile code.
3. Use [`database/users.sql`](database/users.sql) as the users schema reference. Keep an existing users table and confirm its columns before running the MVP migration.
4. On Hostinger, copy [`db_config.php.example`](db_config.php.example) to the directory beside `public_html`, rename it to `db_config.php`, and fill in your Hostinger database settings. Keep the real file outside the public web root. For local XAMPP use, copy `.env.example` to `.env`. Process environment values take priority over both files. Never commit populated credentials.
5. For a fresh database, create the `users` table from [`database/users.sql`](database/users.sql). Keep the existing user table on an existing installation.
6. Import [`database/mvp_migration.sql`](database/mvp_migration.sql) after reviewing its role mapping and confirming the existing `users` columns.
7. Sign in as `sadmin` and change the generated initial password after first login.

The application expects `users.id`, `name`, `username`, `password`, and `salt`. Legacy SHA-512-plus-salt hashes are upgraded to `password_hash()` format after successful login. Existing deployments should verify their account schema and password data before making database changes.

## Database

The supplied SQL dump defines these monitoring tables:

- `devices` — registered sensors.
- `fall` — fall events.
- `fall_alarms` — alarm processing records.
- `pointCloud` — sensor coordinate samples.
- `step` — step measurements.

The dump does not contain `users`, role or permission tables, or building/room structures. It may also differ from the live database. Compare it with the target schema before applying changes; preserve existing device records and historical sensor data.

## Security and deployment status

The MVP adds user administration, buildings/floors/rooms, device assignment history, and a room dashboard. `database/mvp_migration.sql` supplies the required tables and active flags for the management pages. Delete actions use the `is_active` flag; records are retained. The migration has not been run here because the local MySQL socket is unavailable. The previously source-embedded database credential must be rotated with the provider; changing PHP alone does not invalidate it. Use HTTPS in production. The application supports PHP 7.2 or newer; SameSite session-cookie protection is enabled on PHP 7.3 or newer.

## Documentation

- [Technical assessment](docs/TECHNICAL_ASSESSMENT.md) — architecture, endpoints, and known risks.
- [Database schema](docs/DATABASE_SCHEMA.md) — dump-confirmed schema and migration cautions.
- [Role and permission matrix](docs/ROLE_PERMISSION_MATRIX.md) — proposed access model and enforcement requirements.
- [Test report](docs/TEST_REPORT.md) — planned coverage and checks completed to date.
- [Implementation report](docs/IMPLEMENTATION_REPORT.md) — assessment findings and outstanding work.
- [Live schema review](docs/LIVE_DATABASE_SCHEMA_REVIEW.md) — live DB inspection result and required export.
- [Security implementation](docs/SECURITY_IMPLEMENTATION.md) — implemented controls and current limitations.
- [Migration guide](docs/MIGRATION_GUIDE.md) — configuration and planned migration prerequisites.
- [MVP implementation report](docs/MVP_IMPLEMENTATION_REPORT.md) — implemented MVP scope and outstanding issues.
- [MVP test report](docs/MVP_TEST_REPORT.md) — checks and database-dependent work not yet verified.

Other pages under `docs/` are AdminLTE template reference documentation.
