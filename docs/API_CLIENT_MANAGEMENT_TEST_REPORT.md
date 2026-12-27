# API Client Management Test Report

## Automated checks

- `php -l api_clients.php` — passed.
- `php -l php/api_clients.php` — passed.
- `php -l api/v1/services/ClientProvisioning.php` — passed.
- `php -l api/v1/bin/create_client.php` — passed.
- `git diff --check` — passed.

## Runtime checks

Not run in this workspace: browser/session role checks and database-backed provisioning, status changes, rotation, token revocation, and API authentication require a configured application database and logged-in SAdmin/Admin/User sessions. The existing bearer middleware selects only unrevoked, unexpired tokens whose client is currently active, so a disabled client and its revoked tokens are rejected on protected requests.

The API migration must already be applied before using the management screen. No table change is needed for this implementation; company/organisation and description are not represented by the current client schema.
