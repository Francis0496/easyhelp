# Phase 2 Manual Database Test Checklist

1. Start MariaDB in XAMPP.
2. Import `database/schema.sql` through phpMyAdmin.
3. Import `database/seed.sql`.
4. Confirm `easyhelp_db` contains 38 tables.
5. Confirm all tables show InnoDB and `utf8mb4_unicode_ci`.
6. Confirm the seed contains 5 districts, 7 roles, 37 permissions, and 6 API scopes.
7. Confirm `users`, `citizens`, `birth_records`, `death_records`, `certificates`, `api_clients`, and `api_tokens` are empty.
8. Run:

   ```powershell
   C:\xampp\php\php.exe C:\xampp\htdocs\easyhelp\tests\Integration\database_schema_test.php
   ```

9. Import `schema.sql` and `seed.sql` a second time and confirm no duplicate lookup rows are created.
10. Open `http://localhost/easyhelp/health` and confirm the database reports connected.

Expected result: all integration checks pass, repeat import succeeds, and no real or credential-bearing data exists.

