# External Integration API v1 Test Report

## Checks run

- PHP syntax lint across every PHP file under `api/v1` — passed.
- PHP syntax lint for `php/api_clients.php` and `api_clients.php` — passed.
- Postman collection JSON parse — passed.
- `git diff --check` — passed.

## Not run

No database-backed integration suite or configured live MariaDB is available in this workspace, so credentials, scope enforcement against real rows, migration/trigger execution, paging/date query behavior, alarm reset transactions, event replay, and API authentication scenarios were not exercised. The repository contains no project-level test runner or PHP integration test suite. The current production hosting tier is not identifiable from repository files.

WebSocket tests were not run because no WebSocket server is implemented. Hostinger documents that Web and Cloud plans do not accept inbound WebSockets and impose a 120-second request limit; this implementation uses authenticated event polling instead. A WebSocket deployment requires a persistent-capable host and a separate deployed/tested socket service.

Before deployment, back up the database, apply the documented migrations in order, then run the authentication, data-scope, reset, and event-replay scenarios against the target database and hosting tier.
