# MVP Migration Guide

1. Back up the target database.
2. Confirm the live `users` table has `id`, `name`, `username`, `password`, and `salt`; the provided monitoring dump does not include this table.
3. On a new installation only, import `database/users.sql`. Do not import it over an existing users table.
4. Review the documented role mapping at the top of `database/mvp_migration.sql`.
5. Import `database/mvp_migration.sql` into the application database.
6. Confirm the `users` role/status columns and the four new tables exist. Confirm the three existing `devices` rows remain unchanged. The `is_active` fields provide soft-delete behavior for managed records.
7. Sign in as `sadmin` and change its initial password.

The migration is additive. It does not drop/truncate data or alter `devices`, `fall`, `fall_alarms`, `pointCloud`, or `step`. Existing `normal` and unrecognized role values are mapped to `user`; `admin` remains `admin`; `sadmin` and recognized super-admin values map to `sadmin`. Adjust this mapping before import if the actual accounts require a different role assignment.

No migration was executed from this workspace because the configured MariaDB socket is unavailable. Do not import until the target users schema and role mapping are reviewed.
