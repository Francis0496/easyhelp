# Technical overview

## Purpose and boundary

EasyHelp demonstrates centralized management of fictional birth, death, citizen, relationship, certificate, correction, notification, reporting, agency-verification, and REST API data. It is a local academic prototype and does not claim official deployment.

## Three-tier structure

1. Presentation: server-rendered HTML, CSS, and limited browser behavior under `views/` and `public/`.
2. Application: routes, controllers, middleware, validators, and services under `routes/` and `app/`.
3. Data: MariaDB accessed through PDO native prepared statements using the normalized schema under `database/`.

## Request lifecycle

Apache rewrites application requests to `public/index.php`. Bootstrap loads configuration, autoloading, error handling, production-safety validation, and sessions. The router normalizes the path, selects the HTTP-method handler, applies authentication/permission checks, invokes the controller, and emits HTML or JSON. Controllers validate transport concerns; services enforce business rules and transactions; views escape output.

## Principal modules

- Authentication: password hashes, sessions, lockout, CSRF, permission and assignment scope.
- Administration: users, roles, permissions, institutions, locations, facilities, and API clients.
- Organizational IAM: departments, positions, employment status, institution membership, supervisors, and organization-administrator designations.
- Registration: facility notification, district acceptance, national decision, citizen linking, and approval history.
- Certificates: issue, print, verify, revoke, reissue, and public request tracking.
- Interoperability: restricted agency portal and scoped REST API v1.
- Analytics: aggregate filters, privacy suppression, print, and formula-safe CSV.
- Corrections: allowlisted proposals, certificate conflicts, transactional versioning, notifications, and audit evidence.

## Deployment topology

The tested topology is one Windows workstation running Apache/PHP and MariaDB through XAMPP. A production design would place HTTPS termination before Apache, restrict MariaDB to the application network, use a least-privilege database identity, protect runtime storage, centralize logs, and separate encrypted backups.

## Data protection

Passwords and API/tracking/verification credentials are not stored in plaintext. Public and agency responses are minimized. Requester identifiers used for abuse correlation are HMAC-hashed. Approved records have controlled transitions and correction workflows rather than unrestricted editing or deletion.
