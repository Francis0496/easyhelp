# Deployment notes

## Supported demonstration environment

The verified local environment is Windows with XAMPP, Apache 2.4, PHP 8.2, and MariaDB 10.4. The web root is the project `public` directory through the supplied rewrite rules. Follow the [installation guide](../user-guides/installation-guide.md) for the reproducible local setup.

## Release contents

Deploy application source, `database/schema.sql`, `database/seed.sql`, documentation, and tests. Do not distribute `.git`, `.agents`, `AGENTS.md`, `temporary.txt`, local configuration, logs, sessions, temporary output, generated certificates, uploads, or database backups.

## Production configuration

Create `config/local.php` from `config/local.example.php` outside the release package and supply environment-specific values. Use:

- HTTPS with secure cookies;
- independent, randomly generated application, verification, and privacy-HMAC keys;
- a least-privilege MariaDB account with a strong password;
- debug mode disabled;
- a controlled writable location for runtime data;
- server-level access restrictions for configuration, storage, database scripts, documentation, and tests.

The application intentionally refuses production startup when critical settings remain unsafe. Never reuse the fictional development credentials.

## Database deployment

1. Back up the target database using the organization’s approved procedure.
2. Install `database/schema.sql` and then `database/seed.sql` into a new database.
3. Set the configured database host, port, name, user, and password.
4. Create named users through administration; do not run the development-user seed in production.
5. Verify `/health`, sign-in, authorization boundaries, audit logging, and backup restoration.

No migration from an earlier production release is supplied because this is the first academic prototype release.

## Rollback

Retain the prior application package, configuration, and a tested database backup. Rollback means restoring those three items as one consistent set. API tokens and certificate verification links may require reissue if key material changes.

## Known operational limitation

Email/SMS delivery, external identity integration, object storage, queue workers, production observability, multi-factor authentication, password reset, independent penetration testing, and production-scale load testing are outside this prototype. See [known limitations and future work](../dissertation/known-limitations-future-work.md).
