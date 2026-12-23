# MVP Access Rules

- Login reads the account role and active flag from `users`.
- Admin user searches are limited to `role = 'user'`; only SAdmin searches and assigns all three roles.
- Admin cannot create/promote/manage Admin or SAdmin accounts. User Management rejects direct requests from User sessions.
- Room and sensor management pages require an SAdmin session.
- Output from user/device/room records is HTML escaped, writes use prepared statements, and state-changing AJAX requests use the existing session CSRF token.
- Existing SHA-512-plus-salt passwords remain verifiable and upgrade to `password_hash()` after successful login.
- Monitoring connectivity comes from latest `Date` rows in `pointCloud`, `step`, and `fall`; administrative `devices.is_active` is shown separately.

Database-backed behavior is not yet tested because the local DB was unavailable. This MVP does not include per-room user access, audit logs, advanced permissions, alarm acknowledgement, or file upload for room images; room images accept a stored path/URL.
