# Technical Assessment

## Scope and evidence

This assessment uses the PHP/HTML/JS source in the repository and `database/u782565293_fall_detection.sql` (a phpMyAdmin dump for `u782565293_fall_detection`). The dump reports MariaDB 12.3.4 and export PHP 7.2.34. Those are dump metadata, not proof of the currently deployed runtime versions. The dump is a partial application schema: it contains monitoring/device tables but no users, roles, rooms, or access-control tables. No Python source or ingestion process is present in this repository, so Raspberry Pi writer behavior cannot be independently assessed here.

## Existing architecture

- Server-rendered PHP pages and JSON-style PHP endpoints connect to MySQL/MariaDB through `mysqli` (`php/db_connect.php`).
- The dashboard shell is `index.php`. It loads content pages into `#mainContents` through jQuery AJAX.
- The UI uses AdminLTE 3 assets, Bootstrap 4, jQuery, Chart.js, Toastr, Moment/DateRangePicker, and Plotly for 3D point-cloud visualization.
- `composer.json` identifies the AdminLTE project metadata but declares no PHP application packages. The Docker files describe a Node 14/AdminLTE development setup and do not provide the PHP runtime or database service used by the application.
- The code sets the PHP timezone to `Asia/Kuala_Lumpur`.

## Existing page structure

- `index.php`: dashboard shell, sidebar navigation, AJAX-loaded content. The session check at the top is commented out.
- `home.html`: fall detection dashboard (existing file; detailed data behavior should be reviewed before replacing it).
- `visual.html`: point-cloud visualization, polling `php/getjonkerdaily.php` every second.
- `myprofile.php`: reads the signed-in user's `name` and `username` from `users`.
- `changePassword.html`: password change UI; submits to `php/changepassword.php` (verify form behavior before modifying).
- `login.html`: login form submitting to `php/login.php`.
- Sidebar currently links to Fall Detection, Visualisation, Profile, Change Password, and Logout. There are no current building, room, sensor, or user administration pages.

## Technology and versions

- Backend: procedural PHP with `mysqli`; exact deployed PHP version is not declared in the repository.
- Database: MariaDB schema dump reports server version 12.3.4; confirm the target deployment version separately.
- Frontend: AdminLTE 3, Bootstrap 4 and jQuery, with local plugin assets and some CDN assets.
- No application framework, migration tool, test framework, or package-managed PHP dependency set is declared.

## Authentication and security observations

- `php/login.php` looks up `users.username`, then compares a SHA-512 digest of the submitted password plus the row's `salt` to `users.password`.
- Successful login stores `userID` and `name` in the session. `php/logout.php` destroys the session.
- Password changes retain the existing hash-and-salt scheme. The implementation uses legacy `FILTER_SANITIZE_STRING` and string comparisons.
- Profile, password, and analytics handlers perform some session checks, but most data endpoints do not validate authentication or authorization. `index.php` currently has its login gate commented out.
- No role, permission, CSRF, room-access, session regeneration, or audit-log infrastructure was found in the application source.
- Database connection configuration is embedded directly in `php/db_connect.php`; move it to deployment configuration and rotate the exposed credential before deploying changes. This assessment intentionally does not reproduce the secret.

### Milestone 2 update

The MVP now has `sadmin`/`admin`/`user` roles, role-based management pages, and a room dashboard. Session, CSRF, and password-hardening changes are documented in `SECURITY_IMPLEMENTATION.md`.

## Confirmed database usage

Tables referenced directly in application code:

- `devices`: `id BIGINT UNSIGNED` primary key, `device_name VARCHAR(100)` unique, nullable `connect_device_id VARCHAR(100)`, `is_active TINYINT(1)` default 1, and `created_at DATETIME` default current timestamp. Dump contains three rows: `fall-detection-pi1`, `fall-detection-pi2`, and `fall-detection-pi3`. The UUID connection IDs are present in the dump and should be treated as identifiers, not reprinted into UI/reporting.
- `fall`: `id BIGINT UNSIGNED` primary key, `Date DATETIME`, `Fall TINYINT(1)`, `Device VARCHAR(255)`. Indexes on `Date` and (`Device`,`Date`). Dump has no rows.
- `fall_alarms`: `id BIGINT UNSIGNED` primary key, unique `event_uuid CHAR(36)`, `device_name`, `alarm_type`, `detected_at`, processing `status`, `attempt_count`, nullable `last_error`, `created_at`, nullable `processed_at`; indexes on (`status`,`created_at`) and (`device_name`,`detected_at`). Dump has no rows.
- `pointCloud`: `id BIGINT UNSIGNED` primary key, `Date DATETIME`, `x_point`, `y_point`, `z_point DOUBLE`, `Device VARCHAR(255)`. Indexes on `Date` and (`Device`,`Date`). Dump contains 32 records.
- `step`: `id BIGINT UNSIGNED` primary key, `Date DATETIME`, `step INT`, `Device VARCHAR(255)`. Indexes on `Date` and (`Device`,`Date`). Dump contains 14 records.
- `users`: not included in this dump, but `id`, `name`, `username`, `password`, and `salt` are referenced by PHP. `database/users.sql` declares a proposed table, not evidence that this table is deployed.
- `Melaka_traffic`, `uniqlo_1u`, `uniqlo_DA`: referenced by older unrelated endpoints but absent from this dump.

The five dumped tables are InnoDB and use `utf8mb4_unicode_ci`. No foreign keys, roles, permissions, buildings, floors, rooms, room assignments, user-room access, or audit tables are defined. Do not assume the dump is the complete live database; validate it against the target database before applying migrations.

## API endpoints

- `php/login.php`: form login; reads `userEmail` and `userPassword`.
- `php/logout.php`: ends session.
- `php/updateProfile.php`: changes current user's name/username.
- `php/changepassword.php`: changes current user's password.
- `php/getjonker.php`: aggregates fall and step data between `startDate` and `endDate`.
- `php/getjonkerdaily.php`: returns point-cloud coordinates between `exactStartDate` and `exactEndDate`.
- `php/getpasar.php`, `php/getpasardaily.php`, `php/getmonthly.php`: older analytics endpoints for traffic/store datasets.
- `php/index.php`, `php/overall.php`: redirect logic.

These endpoints use POST parameters and JSON/script responses. Existing endpoint request/response shapes should be preserved when adding room filters or authorization.

## Existing functionality to preserve

- Existing login/session behavior and profile/password flows while transitioning authentication safely.
- Fall and step date-range aggregation in `php/getjonker.php`.
- Point-cloud polling and rendering in `visual.html` and `php/getjonkerdaily.php`.
- Existing database table/column names and ingestion compatibility, especially mixed-case `Date` and `pointCloud`.
- Existing device names and `connect_device_id` values; preserve current rows and identifiers. No writer code is present in this repository.

## Proposed implementation changes

1. Compare this supplied dump with the target live schema before writing or applying migrations; this dump has no `users` table even though the PHP application requires it.
2. Add versioned, repeatable migrations for role/permission, building/floor/room, device-room history, user-room access, and audit data, preserving existing tables and records.
3. Add centralized PHP authorization helpers, session hardening, CSRF validation for writes, and server-side room scope enforcement on every protected endpoint.
4. Preserve the existing PHP/AdminLTE stack and current analytics/visualization endpoint contracts while incrementally adding administration pages and data-backed dashboard summaries.
5. Externalize database credentials and use a secure password migration strategy compatible with existing accounts.

## Compatibility risks and open questions

- The supplied dump defines monitoring tables and indexes but appears partial: it omits `users`, though PHP depends on it, and omits legacy analytics tables referenced in older endpoints.
- Dump metadata reports MariaDB 12.3.4 and PHP 7.2.34, but actual deployment versions must be confirmed independently.
- `fall_alarms.status` is a free-form `VARCHAR(20)` with default `pending`; allowed states and the processing worker's transition behavior are not defined by schema alone.
- Existing passwords use a custom SHA-512-plus-salt scheme. Switching to `password_hash()` requires a controlled login-time rehash or reset plan.
- The dashboard authentication gate is disabled in `index.php`, and data endpoints have inconsistent authentication checks; enabling RBAC requires coordinated endpoint and page changes.
- `php/getjonker.php` assumes result rows exist when calculating elapsed time, so empty date ranges may produce invalid values.
- `php/getjonkerdaily.php` uses a one-second UI poll and its grouping logic only adds coordinates for the first matching timestamp group; retain current behavior until point-cloud semantics are confirmed.
- The dump's indexes on (`Device`,`Date`) support device-scoped latest-reading lookups. No index is defined for `fall_alarms.status` alone, but (`status`,`created_at`) supports pending-queue ordering/filtering.
- The Docker setup is for an AdminLTE Node development workflow rather than the PHP application, so it cannot currently reproduce the live PHP/MySQL deployment.
