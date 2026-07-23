# Production security configuration

EasyHelp defaults to development mode but with browser error disclosure disabled. Production deployment must set:

- `EASYHELP_ENV=production`
- `EASYHELP_DEBUG=false`
- `EASYHELP_URL=https://...`
- `EASYHELP_COOKIE_SECURE=true`
- independent random `EASYHELP_AUDIT_HASH_KEY` and `EASYHELP_CERTIFICATE_TOKEN_KEY` values of at least 32 characters
- a least-privilege MySQL account through `EASYHELP_DB_USER` and `EASYHELP_DB_PASSWORD`

The application refuses to start in production when these requirements are not met. Environment variables are preferred; `config/local.example.php` documents an ignored local override alternative.

Production infrastructure must terminate HTTPS, protect configuration and backups, deny web access to `config`, `database`, `docs`, `storage`, and `tests`, rotate keys and API credentials through an approved procedure, centralize protected logs, schedule encrypted backups, and restrict database network access.

HSTS is emitted only on HTTPS requests to avoid breaking local HTTP development.
