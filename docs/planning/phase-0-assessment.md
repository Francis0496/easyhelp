# Phase 0: Environment Assessment and Project Plan

Assessment date: 23 July 2026  
Project: EasyHelp Birth, Death and Civil Registration Management Information System  
Status: Planning prototype; not an official government deployment

## 1. Environment assessment

### Repository

- Project path: `C:\xampp\htdocs\easyhelp`
- Local target URL: `http://localhost/easyhelp/`
- Git is initialized, with no commits yet.
- The repository initially contains only `AGENTS.md`; there is no application implementation or database.
- `AGENTS.md` is untracked and was treated as user-owned project guidance.

### XAMPP and web server

- XAMPP is installed at `C:\xampp`.
- Apache document root is `C:/xampp/htdocs`.
- `ServerName` is `localhost:80`.
- `mod_rewrite` is enabled.
- `AllowOverride All` is enabled for the document root, so project `.htaccess` routing is supported.
- Apache configuration syntax is valid.
- Apache and MariaDB were not listening on ports 80, 443, or 3306 during assessment.
- No application URL test was possible because Phase 1 has not created an entry point and the services were stopped.

### Confirmed versions

| Component | Confirmed version | Assessment |
|---|---|---|
| PHP CLI | 8.2.12, 64-bit, thread safe | Suitable |
| Database server/client | MariaDB 10.4.32, MySQL-compatible | Suitable; design SQL for this version |
| Apache HTTP Server | 2.4.58, Win64 | Suitable |
| Git | Available; repository initialized | Suitable |

MariaDB is the database engine supplied by this XAMPP installation. The project may retain the database name `easyhelp_db`, but documentation must accurately identify the engine as MariaDB rather than Oracle MySQL.

### PHP capabilities

Required capabilities confirmed:

- PDO and `pdo_mysql`
- `mysqli` and `mysqlnd`
- OpenSSL
- sessions
- JSON
- `mbstring`
- `fileinfo`
- cURL
- DOM, XML, SimpleXML, XMLReader, and XMLWriter
- ZIP and zlib
- hashing and cryptographic random support

Useful observations:

- PHP reports OpenSSL as loaded twice. This warning must be corrected before Phase 1 is considered clean.
- `display_errors` is enabled. The application must use environment-specific error handling and suppress details in production mode.
- PHP global defaults do not enable strict session mode, HttpOnly session cookies, or SameSite.
- Global upload and request limits are 40 MB, too broad for civil-record supporting documents; application-level restrictions are required.
- PHP timezone is `Europe/Berlin`; application configuration should explicitly use the approved project timezone, proposed as `Africa/Freetown` for Sierra Leone records, while documenting UTC storage rules.
- MariaDB uses port 3306 and defaults to `utf8mb4`.

## 2. Scope statement

EasyHelp will be a locally hosted dissertation prototype demonstrating centralized management of fictional birth, death, citizen, certificate, notification, approval, reporting, audit, and restricted government-agency verification data in Sierra Leone.

### In scope

- Secure accounts, sessions, roles, granular permissions, and institution assignments
- Birth and death notification, registration, review, approval, rejection, correction, and archival workflows
- Citizen profiles and controlled family relationships
- Certificate requests, issuance, reissue, revocation, print views, and privacy-limited verification
- Health-facility submissions
- Government-agency portal and versioned, scoped REST verification API
- Aggregated reporting and privacy-aware export
- Audit, login-attempt, API-access, and verification histories
- XAMPP installation, demonstration data, testing evidence, technical documentation, and dissertation evidence

### Out of scope or explicitly simulated

- Official government deployment, legal certification, or connection to live Sierra Leone systems
- Real citizen data, national identity integration, production public-key infrastructure, payment processing, SMS delivery, and live email delivery
- Native mobile applications, offline synchronization, biometric matching, and nationwide infrastructure
- Unrestricted third-party database access
- Production-grade high availability, disaster recovery, and national-scale performance certification

## 3. Functional requirements summary

1. Authenticate users securely; support logout, password reset, lockout, profile management, and session control.
2. Authorize every protected operation using permissions plus institutional and geographic scope.
3. Manage users, roles, permissions, institutions, districts, chiefdoms, towns, facilities, and agencies.
4. Capture and manage birth and death notifications and registrations through controlled status transitions.
5. Review, approve, reject, and request correction with attribution and immutable history.
6. Maintain citizens and permitted relationships while applying practical duplicate-detection rules.
7. Issue, reissue, revoke, print, request, and minimally verify certificates using opaque verification tokens.
8. Let authorized agencies submit limited verification requests through a portal and REST API.
9. Authenticate API clients, enforce scopes and rate limits, return consistent JSON, and log access.
10. Produce filterable, printable, exportable, privacy-aware statistical reports.
11. Audit security-sensitive reads, writes, approvals, searches, permission changes, and verification events.
12. Preserve approved civil records through correction/version workflows rather than normal deletion.

## 4. Non-functional requirements summary

- **Security:** prepared statements, strong password hashing, CSRF protection, output escaping, secure cookies, session regeneration, least privilege, rate limiting, upload controls, safe errors, protected secrets, and comprehensive audit trails.
- **Privacy:** fictional data only; data minimization; purpose-limited access; minimal public/API disclosure; aggregated public reporting.
- **Integrity:** transactions, foreign keys, unique constraints, workflow validation, approval history, and controlled correction.
- **Maintainability:** modular three-tier, MVC-inspired PHP; focused classes; reusable validation, authorization, layouts, and error handling; PSR-12-inspired style.
- **Compatibility:** PHP 8.2 and MariaDB 10.4 under the installed XAMPP/Apache environment; no Node.js or major PHP framework without approval.
- **Usability/accessibility:** responsive semantic pages, accessible labels and contrast, field errors, clear statuses, keyboard-friendly controls, and print-friendly documents.
- **Performance:** indexed searches, pagination, bounded exports, aggregate queries, rate limits, and no unnecessary large payloads.
- **Reliability/testability:** deterministic workflows, installable schema, automated checks where practical, security/integration tests, and reproducible manual test lists.
- **Auditability:** attributable and timestamped security and business events; application users cannot casually alter audit records.
- **Documentation:** installation, architecture, data dictionary, API, security, tests, guides, limitations, and traceability evidence maintained by phase.

## 5. Roles and permission outline

Permissions are grants, not role-name checks. Every data permission must also be constrained by record status and the user's assigned district, facility, institution, or agency.

| Role | Principal permissions and constraints |
|---|---|
| Super Administrator | User/institution/RBAC/API-client/settings administration; audit and national-report access; no implicit need to alter approved civil facts |
| National Registrar | National review; birth/death approval and rejection; controlled correction; certificate issue/revoke; national statistics |
| District Registrar | Create/view/submit birth and death records within assigned district; local review/search; print approved certificates |
| Health Facility Officer | Create/view/correct unapproved notifications belonging to assigned facility |
| Government Agency Officer | Submit permitted verification types and view that agency's history; never browse unrestricted civil records |
| Statistics Officer | View/export approved, aggregated data; no unnecessary direct identifiers |
| Citizen/Public User | Public certificate verification, certificate request, and request-status access after appropriate proof |

Initial permission families:

- `users.create`, `users.view`, `users.update`, `users.suspend`
- `roles.manage`, `permissions.manage`, `institutions.manage`, `locations.manage`
- `births.create`, `births.view`, `births.submit`, `births.review`, `births.approve`, `births.correct`
- `deaths.create`, `deaths.view`, `deaths.submit`, `deaths.review`, `deaths.approve`, `deaths.correct`
- `citizens.view`, `citizens.manage`, `relationships.manage`
- `certificates.issue`, `certificates.reissue`, `certificates.revoke`, `certificates.verify`
- `requests.create`, `requests.view`, `requests.manage`
- `agencies.verify`, `agencies.history`, `api.manage`
- `reports.view`, `reports.export`, `audit.view`, `settings.manage`

The Phase 2 schema and Phase 3 authorization design will finalize permission granularity and deny-by-default rules.

## 6. Proposed database entities

### Identity and authorization

- `users`, `roles`, `permissions`, `user_roles`, `role_permissions`
- `password_reset_tokens`, `login_attempts`, `user_sessions` (if database-backed session control is selected)

### Organizations and geography

- `institutions`, `government_agencies`, `health_facilities`
- `districts`, `chiefdoms`, `towns`
- Explicit user-assignment tables where a user may have more than one scoped assignment

### People and relationships

- `citizens`, `citizen_identifiers`, `citizen_relationships`, `informants`
- A separate `parents` table is not currently recommended: parents are citizens linked by typed relationships. Phase 2 will validate handling of unknown/unregistered parents.

### Civil events

- `birth_notifications`, `birth_records`
- `death_notifications`, `death_records`, `death_causes`
- `supporting_documents`, `registration_corrections`, `approval_history`

### Certificates and requests

- `certificates`, `certificate_requests`, `certificate_verifications`, `certificate_reissues`

### Agency API

- `api_clients`, `api_tokens`, `api_scopes`, `api_client_scopes`, `api_access_logs`

### Monitoring and communication

- `audit_logs`, `notifications`, `system_settings`

Design decisions to resolve in Phase 2 include immutable record versioning, polymorphic versus explicit foreign keys for documents/certificates, token rotation, retention periods, duplicate matching, and whether notification-to-registration is one-to-one.

## 7. Risk register

| ID | Risk | Likelihood / impact | Planned response |
|---|---|---|---|
| R01 | Scope exceeds dissertation time | High / High | Enforce phases, acceptance criteria, and a demonstrable core path before enhancements |
| R02 | Sensitive information is overexposed | Medium / Critical | Least privilege, field-level response design, privacy tests, fictional data |
| R03 | Horizontal privilege escalation across districts/agencies | Medium / Critical | Central authorization with ownership/scope checks and negative tests |
| R04 | Approved records are overwritten or deleted | Medium / Critical | Controlled corrections, history, transactions, restricted deletion |
| R05 | Duplicate citizens or events | High / High | Candidate matching, unique business identifiers, warnings, controlled merge policy |
| R06 | Weak local XAMPP defaults leak diagnostics or sessions | High / High | Application security bootstrap, environment modes, secure-cookie readiness, deployment guidance |
| R07 | Tokens/passwords appear in source or logs | Medium / Critical | Hash secrets, local untracked config, redaction, repository scanning |
| R08 | Unsafe supporting-document uploads | Medium / High | MIME/size/extension validation, randomized names, non-public storage, download authorization |
| R09 | API enumeration or abuse | Medium / High | Scoped tokens, generic/minimal responses, rate limits, audit logs, revocation |
| R10 | MariaDB compatibility assumptions fail | Medium / Medium | Target confirmed MariaDB 10.4; test schema and avoid unsupported features |
| R11 | Local service/configuration drift | Medium / Medium | Health check, install guide, explicit app configuration, repeatable checks |
| R12 | Insufficient academic evidence | Medium / High | Traceability, test outcomes, architecture decisions, screenshots, limitations by phase |
| R13 | Legal/business rules are assumed incorrectly | Medium / High | Mark prototype assumptions and avoid claims of statutory compliance |
| R14 | Backup/log/generated files enter Git | Medium / Medium | Phase 1 `.gitignore`, secret scan, storage separation |
| R15 | External CDN unavailable during demo | Medium / Medium | Document dependency; consider approved local assets before final release |

## 8. Implementation roadmap

| Phase | Outcome / exit evidence |
|---|---|
| 0 | Confirmed environment, scope, requirements, roles, entities, risks, and roadmap |
| 1 | Running foundation, configuration, PDO connection, router, safe errors, layout, health check |
| 2 | Installable normalized schema and fictional lookup seed; indexes, constraints, ERD, dictionary |
| 3 | Secure authentication, sessions, lockout, RBAC/permissions, protected routes, tests |
| 4 | Audited administration of users, access control, organizations, facilities, and locations |
| 5 | End-to-end birth notification/registration review workflow with authorization and audit |
| 6 | End-to-end death notification/registration review workflow with authorization and audit |
| 7 | Citizen profiles, event linking, relationships, search, duplicate controls, corrections |
| 8 | Certificate lifecycle, requests, print view, opaque verification token, public verification |
| 9 | Restricted government-agency portal, verification history, and agency audit trail |
| 10 | Versioned REST verification API with tokens, scopes, rate limits, logs, docs, security tests |
| 11 | Role dashboards and privacy-aware filtered reports, print views, and CSV export |
| 12 | Notifications, corrections, amendment approval, history, and status tracking |
| 13 | Full security review and hardening across sessions, inputs, uploads, authorization, API, errors, and logs |
| 14 | End-to-end, role, permission, API, browser, workflow, and regression testing; defect fixes |
| 15 | Installation/user/admin/API/technical documentation and dissertation evidence package |
| 16 | Clean install/release verification, credential review, deployment notes, viva script, final checklist |

## 9. Phase 0 decisions and constraints

- No application modules or database objects were created.
- Use plain PHP 8.2, PDO, MariaDB, Apache, HTML5, Tailwind CSS (initially CDN), and vanilla JavaScript.
- Use a modular three-tier, MVC-inspired structure with centralized routing, validation, authorization, configuration, and errors.
- Store secrets outside tracked source; Phase 1 will establish the convention and ignore rules.
- Treat timestamps consistently: record civil-event local date/time explicitly where needed and use a documented standard for system audit timestamps.
- Treat API integration as a secure prototype/simulation unless connected systems are explicitly approved later.
- Each later phase remains subject to explicit user authorization.

