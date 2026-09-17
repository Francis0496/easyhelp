# EasyHelp

EasyHelp is an undergraduate dissertation prototype for managing fictional birth, death, citizen, certificate, and civil-registration information in Sierra Leone. It is not an official government system and must not contain real civil-registration records.

## Current status

Phases 0–17 provide the framework-free PHP foundation, normalized MariaDB schema, authentication and authorization, administration, birth and death workflows, citizens and relationships, certificates, agency verification, REST API interoperability, privacy-aware reports, controlled corrections, notifications, security hardening, integration testing, dissertation documentation, and final release-readiness evidence.

Phase 19A adds public certificate-request processing: staff review, approved-registration matching, rejection/cancellation, readiness, and verified collection. See the [processing guide](docs/user-guides/certificate-request-processing.md) and [test report](docs/testing/phase-19a-certificate-requests.md). The [progress checklist](docs/planning/progress-checklist.md) records unfinished IAM and platform acceptance work; historical phase completion is not overall production readiness.

For an existing database, apply the additive request migration:

```powershell
C:\xampp\php\php.exe database/apply-certificate-requests.php
```

Use `C:\xampp\php\php.exe tests/run-isolated-regression.php` for the existing test suites and `C:\xampp\php\php.exe tests/Integration/certificate_request_workflow_test.php` for the new workflow. These create disposable isolated databases; do not run legacy integration suites directly against working civil-registration data because some cleanup queries are broad.

## Requirements

- XAMPP with Apache 2.4
- PHP 8.2 with PDO MySQL, OpenSSL, mbstring, and fileinfo
- MariaDB 10.4
- A browser

Confirmed development environment: Apache 2.4.58, PHP 8.2.12, and MariaDB 10.4.32.

## Local setup

1. Place the repository at `C:\xampp\htdocs\easyhelp`.
2. If local settings differ, copy `config/local.example.php` to `config/local.php` and edit the copy.
3. Start Apache and MariaDB from the XAMPP Control Panel.
4. Import `database/schema.sql` and then `database/seed.sql` through phpMyAdmin.
5. Open `http://localhost/easyhelp/`.

## Run foundation tests

From PowerShell:

```powershell
C:\xampp\php\php.exe C:\xampp\htdocs\easyhelp\tests\run.php
```

To check PHP syntax across the project:

```powershell
Get-ChildItem C:\xampp\htdocs\easyhelp -Recurse -Filter *.php |
    ForEach-Object { C:\xampp\php\php.exe -l $_.FullName }
```

## Configuration

Tracked defaults are in `config/app.php` and `config/security.php`. Put machine-specific values and credentials in the ignored `config/local.php`. Never commit passwords, tokens, certificates, logs, uploaded documents, or generated records.

## Health endpoints

- Browser: `http://localhost/easyhelp/health`
- JSON: `http://localhost/easyhelp/api/health`

After the Phase 2 database import, the page should show both the PHP foundation and database connection as operational.

## Security notes

- Application errors are logged instead of displayed as PHP stack traces.
- Security response headers are applied centrally.
- PDO is configured for exceptions and native prepared statements.
- Local HTTP uses non-secure cookies; production deployment must use HTTPS and enable the secure-cookie setting.
- Only fictional demonstration data may be used.

## Troubleshooting

- **Apache will not start:** check whether another service is using port 80 and run `C:\xampp\apache\bin\httpd.exe -t`.
- **OpenSSL already loaded warning:** the local `php.ini` contains both `extension=openssl` and `extension=php_openssl.dll`; keep only the declaration appropriate for the installed XAMPP PHP build.
- **Database not ready:** start MariaDB, import `database/schema.sql`, then import `database/seed.sql`.
- **404 for every route:** confirm Apache `mod_rewrite` is enabled and `AllowOverride All` applies to `C:\xampp\htdocs`.

## Documentation

- Phase 0 assessment: `docs/planning/phase-0-assessment.md`
- Architecture foundation: `docs/architecture/foundation.md`
- Organizational IAM: `docs/architecture/organizational-iam.md`
- Premium interface system: `docs/architecture/premium-interface-system.md`
- Role-aware sidebar: `docs/architecture/role-aware-sidebar.md`
- Unified SVG icon system: `docs/architecture/icon-system.md`
- Guided civil-registration interface: `docs/architecture/guided-civil-registration-interface.md`
- Progress: `docs/planning/progress-checklist.md`
- Testing: `docs/testing/`


## Development accounts

Create or refresh fictional accounts locally:

```powershell
C:\xampp\php\php.exe C:\xampp\htdocs\easyhelp\database\seed_development_users.php
```

Usernames: `super.admin`, `national.registrar`, `district.registrar`, `facility.officer`, `agency.officer`, `statistics.officer`, and `public.user`.

Government agency officers with the `agencies.verify` permission and an active agency assignment can use `/agency` to submit purpose-bound certificate verification requests and review scoped verification history. REST API v1 provides separately authenticated, scoped interoperability. Both surfaces are deliberately privacy-limited.

Shared local-only password: `EasyHelp-Demo-2026!`. Change it before any non-local demonstration. Never use these credentials for production.

Run authentication security tests:

```powershell
C:\xampp\php\php.exe C:\xampp\htdocs\easyhelp\tests\Security\authentication_test.php
```
## Administration

Sign in as `super.admin` and open `http://localhost/easyhelp/admin`. Administrative actions require explicit permissions, CSRF tokens, server-side validation, and create audit records.
## Birth registration

Authorized facility and registrar accounts can open `http://localhost/easyhelp/births`. The Phase 5 workflow supports fictional draft notifications, submission, district acceptance, registration creation, and national decisions.
## Death registration

Authorized facility and registrar accounts can open `http://localhost/easyhelp/deaths`. The workflow supports fictional draft notifications, cause and certification data, district registration, and national decisions.
## Citizen registry

Authorized registrars can open `http://localhost/easyhelp/citizens` to search scoped profiles, inspect linked civil records, manage relationships, review duplicate candidates, and submit controlled correction requests.
## Certificate management

National registrars can manage certificates at `http://localhost/easyhelp/certificates`. Public users can use `/verify`, `/certificate-request`, and `/request-status`. Verification responses intentionally disclose only limited information.


## REST API v1

Super administrators can manage agency API clients at /admin/api-clients. API consumers use versioned /api/v1/verify/* JSON endpoints with scoped, expiring bearer tokens. See docs/api/README.md for endpoints and examples.

## Reports and dashboards

Users with `reports.view` can open `/reports` for privacy-aware aggregate analytics. Authorized exports contain category/count columns only, neutralize spreadsheet formula prefixes, and respect date, status, district, and assignment filters.
## Corrections and notifications

Authorized registrars use `/corrections` for reviewed, versioned changes to approved birth and death registrations. All signed-in users can use `/notifications`; notification ownership and safe internal action links are enforced server-side.
## Production security

Browser error disclosure is disabled by default. Production mode requires HTTPS, secure cookies, independent random security keys, and a least-privilege database user; startup fails when these controls are unsafe. See `docs/architecture/production-security-configuration.md` and `config/local.example.php`.
## Integration test status

The Phase 14 end-to-end suite connects registration, citizen, certificate, public verification, agency verification, REST API, reporting, corrections, notifications, and audit modules. The complete automated regression passes 210 of 210 project regression checks. See `docs/testing/phase-14-system-integration.md`.
