# Database Installation

## XAMPP/phpMyAdmin method

1. Start MariaDB from the XAMPP Control Panel.
2. Open `http://localhost/phpmyadmin/`.
3. Select **Import**.
4. Import `C:\xampp\htdocs\easyhelp\database\schema.sql`.
5. Import `C:\xampp\htdocs\easyhelp\database\seed.sql`.
6. Confirm that `easyhelp_db` exists and uses `utf8mb4_unicode_ci`.

The scripts are repeatable: tables use `CREATE TABLE IF NOT EXISTS`, lookup inserts use stable unique keys, and settings use an upsert.

## Command-line method

For a default local XAMPP installation:

```powershell
C:\xampp\mysql\bin\mysql.exe -u root < C:\xampp\htdocs\easyhelp\database\schema.sql
C:\xampp\mysql\bin\mysql.exe -u root easyhelp_db < C:\xampp\htdocs\easyhelp\database\seed.sql
```

If the local root account has a password, add `-p` and enter it interactively. Do not put the password in repository files or command history.

## Application configuration

Copy `config/local.example.php` to the ignored `config/local.php` only when settings differ from the tracked local defaults.

For later deployment, create a least-privilege database account rather than using MariaDB root. Required grants will be finalized once application write paths exist.

## Verification queries

```sql
USE easyhelp_db;

SELECT COUNT(*) AS table_count
FROM information_schema.tables
WHERE table_schema = 'easyhelp_db'
  AND table_type = 'BASE TABLE';

SELECT table_name, engine, table_collation
FROM information_schema.tables
WHERE table_schema = 'easyhelp_db'
ORDER BY table_name;

SELECT COUNT(*) AS foreign_key_count
FROM information_schema.referential_constraints
WHERE constraint_schema = 'easyhelp_db';

SELECT COUNT(*) AS district_count FROM districts;
SELECT COUNT(*) AS role_count FROM roles;
SELECT COUNT(*) AS permission_count FROM permissions;
```

Expected minimums for the Phase 2 baseline:

- 38 base tables
- 5 fictional/sample districts
- 7 system roles
- 37 granular permissions
- 6 API scopes
- No seeded users, citizens, civil records, certificates, API clients, or tokens

## Clean reinstall during development

Back up any needed fictional test data, then explicitly drop `easyhelp_db` through phpMyAdmin and repeat the two imports. Do not use this procedure once records need to be preserved. Normal later upgrades should use ordered migrations.

