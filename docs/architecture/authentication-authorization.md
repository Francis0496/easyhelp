# Authentication and Authorization Architecture

## Authentication

- Usernames and emails are looked up with prepared PDO statements.
- Passwords use PHP `password_hash()` and `password_verify()`.
- Responses use a generic failure message for invalid credentials, unknown accounts, locked accounts, and suspended accounts.
- Five failed attempts lock an account for 15 minutes.
- Login attempts store keyed hashes of identifiers, IP addresses, and user agents.
- Successful login regenerates the session identifier and caches the user's current permissions and scope assignments.
- Login and logout events are written to the audit log.

## Sessions and CSRF

- Sessions use cookies only, strict mode, HttpOnly, SameSite Lax, a project-specific cookie path, and local filesystem storage outside the public directory.
- Idle sessions expire after 30 minutes.
- Every state-changing form requires a 256-bit CSRF token compared with `hash_equals()`.
- Production HTTPS configuration must set `cookie_secure` to true.

## Authorization

- Permissions come from `user_roles -> role_permissions -> permissions`.
- Role names are never used as authorization decisions.
- District, health-facility, and government-agency assignments are loaded independently.
- `AuthMiddleware` protects authenticated routes.
- `PermissionMiddleware` provides deny-by-default capability checks and controlled HTTP 403 responses.
- Later domain modules must combine permission checks with ownership/status/scope checks in their services.

## Development accounts

`database/seed_development_users.php` is CLI-only and hashes the shared local demonstration password at runtime. It creates seven fictional accounts, one for each project role. It must not be used for production deployment.

## Deferred items

- Password reset delivery is deferred because local email delivery is unavailable. The token table already exists; a later approved workflow must use single-use hashed tokens and generic request responses.
- Optional two-step verification remains a documented future enhancement.

