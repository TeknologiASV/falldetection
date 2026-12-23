# Live Database Schema Review

## Result

The monitoring dump defines `devices`, `fall`, `fall_alarms`, `pointCloud`, and `step`, but not `users`. The configured local MariaDB could not be reached using either system PHP or XAMPP PHP (local MySQL socket missing). No SQL has been applied.

The app source expects `users.id`, `name`, `username`, `password`, and `salt`. The user directed using `database/users.sql` as the schema reference. `database/mvp_migration.sql` assumes those five columns and conditionally adds `role` and `is_active`.

Review the live `users` table and the role mapping at the top of `mvp_migration.sql` before import. Existing unknown/`normal` roles map to `user`; known admin/sadmin values retain their elevated role. The migration does not alter monitoring tables or existing device records.
