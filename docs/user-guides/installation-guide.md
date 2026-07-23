# Installation guide

## Supported local environment

- Windows with XAMPP
- Apache 2.4 with `mod_rewrite`
- PHP 8.2 with PDO MySQL, OpenSSL, mbstring, and fileinfo
- MariaDB 10.4
- Project path: `C:\xampp\htdocs\easyhelp`
- URL: `http://localhost/easyhelp`
- Database: `easyhelp_db`

Confirmed development versions are Apache 2.4.58, PHP 8.2.12, and MariaDB 10.4.32.

## Install

1. Place the project in `C:\xampp\htdocs\easyhelp`.
2. Start Apache and MySQL/MariaDB in XAMPP.
3. Open `http://localhost/phpmyadmin`.
4. Import `database/schema.sql`.
5. Import `database/seed.sql`.
6. Create fictional development users:

```powershell
C:\xampp\php\php.exe C:\xampp\htdocs\easyhelp\database\seed_development_users.php
```

7. Open `http://localhost/easyhelp/health`.
8. Confirm the application and database report operational.

## Development accounts

The local-only shared password is `EasyHelp-Demo-2026!`.

| Username | Demonstration role |
| --- | --- |
| `super.admin` | Super administrator |
| `national.registrar` | National registrar |
| `district.registrar` | District registrar |
| `facility.officer` | Health facility officer |
| `agency.officer` | Government agency officer |
| `statistics.officer` | Statistics officer |
| `public.user` | Citizen/public user |

Never use these credentials outside local fictional demonstrations.

## Configuration

Tracked defaults are in `config/app.php` and `config/security.php`. Copy `config/local.example.php` to the ignored `config/local.php` for machine-specific settings, or use the documented `EASYHELP_*` environment variables.

Production mode requires HTTPS, secure cookies, independent random keys, and a least-privilege database account. Unsafe production settings cause startup to fail.

## Verification commands

```powershell
Get-ChildItem C:\xampp\htdocs\easyhelp -Recurse -Filter *.php |
    ForEach-Object { C:\xampp\php\php.exe -l $_.FullName }
```

Run every test:

```powershell
Get-ChildItem C:\xampp\htdocs\easyhelp\tests -Recurse -Filter *test.php |
    ForEach-Object { C:\xampp\php\php.exe $_.FullName }
```

## Troubleshooting

- Database connection refused: start MariaDB and confirm port 3306.
- MySQL shuts down unexpectedly: inspect XAMPP’s MariaDB error log before modifying files.
- Routes return 404: enable `mod_rewrite` and `AllowOverride All`.
- Apache does not start: check port conflicts and run `C:\xampp\apache\bin\httpd.exe -t`.
- OpenSSL loaded twice: remove the duplicate OpenSSL extension declaration from the active XAMPP `php.ini`.
