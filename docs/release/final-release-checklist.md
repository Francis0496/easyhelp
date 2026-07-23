# EasyHelp final release checklist

Release target: dissertation prototype v1.0.0  
Prepared: 23 July 2026

EasyHelp is a fictional academic prototype. It is not an official government service and must contain fictional demonstration data only.

## Repository and configuration

- [x] Local secrets (`.env` and `config/local.php`) are absent from the release.
- [x] Runtime logs, sessions, temporary files, generated certificates, uploads, and database backups are ignored.
- [x] Tracked configuration contains development placeholders only.
- [x] Production startup rejects placeholder keys, insecure cookies, HTTP, and privileged database accounts.
- [x] Source scan found no private keys, OpenAI-style secret keys, or long bearer credentials.

## Installation and data

- [x] Schema and seed install successfully into an isolated empty MariaDB database.
- [x] The clean schema contains 38 InnoDB/utf8mb4 tables and 102 foreign keys.
- [x] Seven roles, 37 permissions, and six API scopes are seeded.
- [x] No citizens, civil records, certificates, API clients, or API tokens are seeded.
- [x] The isolated validation database is removed after testing.
- [x] Existing local user-created configuration is preserved.

## Quality and evidence

- [x] PHP source passes syntax validation.
- [x] Documentation inventory and relative links pass automated checks.
- [x] Release-readiness checks pass.
- [x] Complete automated regression passes.
- [x] Application health and authentication boundaries pass local HTTP smoke checks.
- [x] Installation, operation, administration, agency, API, limitations, testing, and viva guidance is available.

## Release boundary

This release is suitable for local academic demonstration and evaluation. Production deployment requires an independent security review, production-scale performance testing, operational monitoring, backups, key management, least-privilege database credentials, HTTPS, and organization-specific governance.
