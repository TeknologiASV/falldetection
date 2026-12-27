# API Client Management Test Report

## Automated checks

- `php -l api_clients.php` — passed.
- `php -l php/api_clients.php` — passed.
- `php -l api/v1/services/ClientProvisioning.php` — passed.
- `php -l api/v1/bin/create_client.php` — passed.
- `git diff --check` — passed.

## Runtime checks

Not run in this workspace: browser/session role checks and database-backed provisioning, building grants, status changes, rotation, token revocation, and API authentication require a configured application database and logged-in SAdmin/Admin/User sessions. The current bearer middleware selects only unrevoked, unexpired tokens whose client is currently active, and enforces device activity for legacy device-scoped clients.

Apply the API v1 external integration migration after the existing dashboard and API migrations. It adds organisation data, explicit building grants, nullable legacy device scope and reset/outbox metadata. See [External API Test Report](</Applications/XAMPP/xamppfiles/htdocs/falldetection/docs/EXTERNAL_API_TEST_REPORT.md>) for the broader integration API checks and runtime limitations.
