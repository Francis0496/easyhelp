# Phase 1 Foundation Architecture

## Request lifecycle

1. Apache rewrites project requests into `public/index.php`.
2. `bootstrap.php` registers the project autoloader, merges optional local configuration, fixes the application timezone, and registers centralized error handling.
3. The front controller applies security headers and loads web and API route definitions.
4. `Request` normalizes the URL relative to `/easyhelp`.
5. `Router` selects a handler by exact HTTP method and normalized path.
6. Controllers coordinate application services and render views or JSON responses.
7. `View` escapes dynamic output explicitly and composes content into reusable layouts.

## Layer boundaries

- Presentation: `views/` and `public/assets/`
- Application: controllers, future services, validators, middleware, and core request handling
- Data: `Database` supplies a single PDO connection configured for exceptions, native prepared statements, and associative results

SQL and domain models are intentionally absent until Phase 2.

## Configuration

Tracked defaults live under `config/`. Machine-specific credentials belong in the ignored `config/local.php`, based on `config/local.example.php`. Recursive replacement allows local values without duplicating the complete configuration.

The development default uses an empty XAMPP root password only as a local compatibility assumption. A non-empty least-privilege database account will be recommended when the Phase 2 installation workflow is defined.

## Error handling

PHP display errors are disabled at application bootstrap, regardless of XAMPP's global setting. Errors and uncaught exceptions are logged to `storage/logs/application.log`. Browser responses use a controlled error page; development mode may show the exception message but never emits a stack trace.

## Security baseline

- Front-controller-only application execution
- Directory indexes disabled
- CSP, frame denial, no-sniff, referrer, and permissions headers
- PDO exception mode and native prepared statements
- Central HTML escaping helper
- Ignored credentials, logs, uploads, sessions, certificates, backups, and temporary files
- Secure session policy values prepared for Phase 3
- HTTPS-ready cookie switch; it remains false for local HTTP development

## URL design

- Web health: `/easyhelp/` and `/easyhelp/health`
- Machine health: `/easyhelp/api/health`
- Public assets: `/easyhelp/public/assets/...`

Later REST interoperability routes will be versioned under `/easyhelp/api/v1/`.

