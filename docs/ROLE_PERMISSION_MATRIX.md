# MVP Role Rules

| Feature | SAdmin | Admin | User |
|---|---:|---:|---:|
| Dashboard, fall detection, visualisation | Yes | Yes | Yes |
| User Management page | Yes | Yes | No |
| List/manage SAdmin accounts | Yes | No | No |
| Create/manage Admin accounts | Yes | No | No |
| Create/manage User accounts | Yes | Yes | No |
| Building/floor/room management | Yes | No | No |
| Sensor management and room assignment | Yes | No | No |

Roles are loaded from the database during login and stored in the server-side session. The management pages enforce role checks in PHP as well as in the sidebar. Admin user queries are restricted to `role = 'user'` so SAdmin/Admin accounts do not appear in those lists.
