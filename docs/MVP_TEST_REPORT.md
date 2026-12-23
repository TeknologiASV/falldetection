# MVP Test Report

## Checks run

- PHP lint passed for all new/updated role, dashboard, user, room, and sensor PHP files.
- CLI checks passed for SAdmin/Admin/User sidebar visibility, non-SAdmin rejection on room/sensor routes, User rejection on User Management, and the Admin/SAdmin user-management permission matrix.
- `git diff --check` passed.

## Not run

- SQL import, login, CRUD, or sensor assignment against MariaDB: local socket was unavailable.
- Browser integration: sandbox prevented binding a local development server port.
- Dashboard totals/connectivity against actual records.
- Regression test against Raspberry Pi ingestion.

Do not treat the MVP as database-verified until `mvp_migration.sql` is reviewed and exercised on a database copy.
