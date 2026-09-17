# Changelog

All notable project changes are documented here.

## [Unreleased]
- 2026-09-17 — Phase 19D: completed agency-specific workflows, confirmed-access auditing, and statistical privacy controls.
  - Added dedicated agency desks on `/agency` for the **Sierra Leone Immigration Department** (`EH-AGENCY-IMM`) and **Sierra Leone Police** (`EH-AGENCY-SLP`).
  - Added Immigration Lineage Verification (child & parent citizen number matching) and Birth/Age Verification workflows to corroborate citizenship and passport eligibility without extraneous personal data disclosure.
  - Added Police Criminal Investigation Deceased Verification and Age & Juvenile Confirmation workflows to establish deceased status and legal age thresholds for criminal prosecution / protective custody.
  - Added confirmed record-view auditing (`RECORD_VIEW`) across birth notifications, death notifications, citizen profiles, and certificates, ensuring audit records reflect confirmed data retrieval rather than mere HTTP route visits.
  - Added uniform statistical privacy controls: small-count suppression (`<3`) on reporting metric cards and CSV exports, plus `ReportService::calculateBarWidth()` 4% fixed indicator track to prevent mathematical deduction of suppressed counts from CSS widths.
  - Added repeatable migration 007 (`007_agency_workflows.sql`) adding `verification_type` to `certificate_verifications` and seeding demonstration agencies `EH-AGENCY-IMM` and `EH-AGENCY-SLP`.
  - Added fictional demonstration accounts `immigration.officer` and `police.officer`.
  - Added 20 focused integration checks (13 agency workflows + 7 privacy/audit) and confirmed all 28 regression suites pass in isolated test environments with zero PHP syntax errors.
- 2026-09-16 — Phase 19C: completed MFA recovery, administrative MFA reset, and password-reset workflow.
- Added 8 single-use hashed recovery codes (`user_mfa_recovery_codes`) generated upon initial MFA enrollment confirmation with user instructions.
- Added emergency sign-in fallback route (`/mfa/recover`) allowing authentication with valid single-use recovery codes, lockout clearance, and audit logging.
- Added administrative MFA reset action (`/admin/users/mfa-reset`) for central administrators to clear stranded authenticators and recovery codes with audit logging and user notification.
- Added end-to-end password reset workflow (`/forgot-password` and `/reset-password`) using SHA-256 hashed single-use 64-character tokens expiring in 60 minutes, generic non-enumerating responses, minimum 12-character password complexity, lockout clearance, and audit logging.
- Added repeatable migration 006 for `user_mfa_recovery_codes` table; updated master schema to 45 base tables.
- Added 20 focused integration checks (`tests/Integration/password_reset_and_mfa_recovery_test.php`); confirmed all 26 regression suites pass in isolated test environments with zero PHP syntax errors.
- 2026-09-16 — Phase 19B: completed departmental IAM account requests, central approval workflow, and periodic access-review governance.
- Added departmental organization administrator request submission (CREATE, MODIFY, SUSPEND, REACTIVATE, TERMINATE) with institution scoping, target validation, and cancellation.
- Added central NCRA staff queue (`/admin/iam/requests`), request detail view, review notes, rejection, and transactional approval execution (user provisioning, role assignment, employment updating, account suspension/reactivation/termination).
- Added access-review campaigns (`/admin/iam/reviews`) capturing live role and permission snapshots of active employees, reviewer assignments, and decision recording (CONFIRMED, MODIFY_REQUESTED, REVOKE_REQUESTED) with overdue tracking.
- Added repeatable migration 005 for `iam_requests` and `access_reviews` tables; updated master schema to 44 base tables; added audit logging and in-system notifications for all governance events.
- Added 25 focused integration checks (`tests/Integration/iam_governance_test.php`); confirmed all 25 regression suites pass in isolated test environments with zero PHP syntax errors.
- 2026-09-16 — Phase 19A: completed staff processing of public certificate requests with review, approved-record matching, readiness, collection, rejection and cancellation.
- Added subject/reference capture, permission-controlled queue/detail pages, internal decision notes, immutable application audit events, stale-action protection, and safe tracking guidance.
- Added repeatable migration 004 for request subject/reference, certificate link and fulfilment timestamps; existing requests are preserved. No permission grants were broadened.
- Added 27 focused integration checks and an isolated regression runner; 223 existing checks passed without touching working civil records or audit data.
- Browser checks covered the new request surfaces at mobile/tablet/desktop widths; remaining IAM and whole-platform acceptance work is tracked separately.
- Completed Phase 18E guided birth, death, and citizen interface redesign.
- Added structured forms, required-field guidance, workflow progress, role-aware actions, list summaries, filters, status badges, duplicate review, relationships, linked records, and empty states.
- Preserved all field names, workflow transitions, permission checks, and decision values.
- Added fourteen civil-registration interface checks and confirmed 210 of 210 project regression checks pass.
- Completed Phase 18D allowlisted inline SVG icon system and workspace visual refinement.
- Replaced sidebar letter markers with meaningful icons while retaining accessible visible labels.
- Added icons to dashboard capabilities, key actions, certificate eligibility, mobile controls, and secure sign-out.
- Added ten icon-system integration checks and confirmed 196 of 196 project regression checks pass.
- Completed Phase 18C role-aware sidebar navigation, mobile drawer, dashboard capability translation, and certificate eligibility repair.
- Replaced the authenticated horizontal menu with grouped permission-aware workspace navigation.
- Added twelve sidebar and certificate experience integration checks.
- Confirmed 186 of 186 project regression checks pass.
- Completed Phase 18B platform UX audit and premium shared design foundation.
- Added cohesive design tokens, premium authentication, protected-workspace identity, active navigation, refined forms, cards, tables, feedback states, responsive behavior, reduced motion, and print safeguards.
- Added ten premium design integration checks and platform modernization documentation.
- Confirmed 174 of 174 project regression checks pass.

- Added the simplified EasyHelp shield-and-family brand mark to shared navigation and browser icons.
- Completed Phase 18A organizational IAM foundation with departments, positions, individual employment profiles, organization administrators, login eligibility enforcement, and audit events.
- Added a responsive, permission-protected organizational IAM administration workspace.
- Added clean-install employment seeding and ten organizational IAM integration checks.
- Expanded the schema to 42 tables and 115 foreign keys.
- Confirmed 164 of 164 project regression checks pass.

## [1.1.0] — 23 July 2026

### Phase 17 — Unified homepage and responsive navigation

- Replaced the obsolete root health screen with a holistic platform homepage.
- Added shared public and permission-aware authenticated navigation.
- Added an accessible mobile disclosure menu, skip navigation, focus styles, and asset cache versioning.
- Improved responsive cards, forms, reports, tables, certificates, notifications, and footer behavior.
- Added ten homepage and navigation integration checks.
- Confirmed 154 of 154 project regression checks pass.

### Database changes

- None.


## [1.0.0] — 23 July 2026

### Phase 16 — Final release preparation

- Added final release, deployment, feature, and viva documentation.
- Verified a clean schema and seed installation in an isolated database.
- Added ten automated release-readiness checks.
- Audited release candidates for local configuration, generated artifacts, and high-risk secret patterns.
- Confirmed 144 of 144 project regression checks and all 74 PHP syntax checks pass.
- Preserved existing local user-created API configuration.

### Database changes

- None. The temporary clean-install validation database was removed.

### Phase 15 — Documentation and dissertation evidence (23 July 2026)

#### Documentation

- Added installation, user, administrator, and agency guides.
- Added technical overview, final test report, and documentation index.
- Added functional and non-functional traceability evidence.
- Added screenshot, known-limitations, future-work, and viva guides.
- Corrected stale README and progress claims.
- Added automated documentation integrity and internal-link checks.

#### Database changes

- None.
### Phase 14 — System integration testing (23 July 2026)

#### Testing

- Added a 15-check cross-module civil-registration lifecycle test.
- Added a seven-role required/forbidden permission matrix.
- Completed browser acceptance at desktop and mobile widths.
- Confirmed 124 of 124 regression checks pass.
- Verified complete integration-fixture cleanup without deleting user-created API configuration.

#### Database changes

- None.
### Phase 13 — Full security hardening (23 July 2026)

#### Security

- Disabled debug disclosure by default and added environment-based secret/configuration overrides.
- Added a fail-closed production configuration guard.
- Added periodic session rotation, logout-cookie expiration, and constant-work unknown-user password checks.
- Added HMAC-keyed public verification throttling and certificate-request submission throttling.
- Tightened full-certificate authorization to block public and agency direct-object access.
- Added COOP, CORP, no-store, cross-domain-policy denial, and conditional HSTS headers.
- Added focused hardening tests and production deployment guidance.

#### Database changes

- None.
### Phase 12 — Notifications and corrections (23 July 2026)

#### Added

- Controlled, allowlisted correction request and registrar decision workflow.
- Transactional amendment application, record version increments, and before/after audits.
- Duplicate, scope, replay, and active-certificate conflict controls.
- Permission-derived reviewer messages, requester decisions, and owner-only notification inbox.
- Automated correction and notification integration tests.

#### Database changes

- None; existing correction, approval-history, notification, and audit tables support the workflow.
### Phase 11 — Reports and dashboards (23 July 2026)

#### Added

- Role-aware dashboard totals and aggregate civil-registration analytics.
- Birth, death, certificate, verification, status, and late-registration reports.
- Date, district, and status filters with district-scope enforcement.
- Small-cell privacy suppression, print views, and safe CSV exports.
- Automated reporting and privacy tests.

#### Database changes

- None; reports use prepared aggregate queries over existing indexed tables.
### Phase 10 — REST API interoperability (23 July 2026)

#### Added

- Six versioned, purpose-bound JSON verification endpoints.
- API client, scope, one-time token issuance, expiry, revocation, and management UI.
- Per-client rolling rate limiting and consistent request-ID response envelopes.
- HMAC-minimized access logging and API audit events.
- Automated security tests and API documentation.

#### Database changes

- None; Phase 2 API tables and scopes were activated without schema changes.
### Phase 9 — Government agency portal (23 July 2026)

#### Added

- Permission-gated portal with assignment-scoped certificate verification.
- Mandatory verification purpose, optional request reference, restricted results, and scoped history.
- HMAC-hashed requester metadata and linked agency audit events.
- Automated integration coverage and a manual browser checklist.

#### Database changes

- None; existing verification, assignment, and audit tables support this phase.

#### Security

- Server-side agency scope enforcement and privacy-limited output.

### Phase 8 — Certificate management (23 July 2026)

#### Added

- Birth and death certificate issuance from approved registrations
- Print-friendly prototype certificate template
- Hash-only opaque verification token design
- Privacy-limited public certificate verification
- Certificate revocation and lineage-preserving reissue
- Public certificate requests and one-time tracking tokens
- Verification, request, issuance, reissue, and revocation logging
- Certificate lifecycle integration and authorization tests

### Phase 7 — Citizen and family relationship module (23 July 2026)

#### Added

- Scoped citizen search, creation, and profile pages
- Linked birth and death record views
- Exact and phonetic duplicate candidate detection
- Typed citizen relationships with self-link/date/duplicate protection
- Automatic parent-child relationships from birth registration
- Controlled correction-request submission for approved records
- Citizen and relationship integration tests

### Phase 6 — Death notification and registration (23 July 2026)

#### Added

- Scoped death notification form with cause, medical certification, and informant data
- Draft and submission workflow
- District review and transactional deceased-person/registration creation
- National approval, rejection, and correction requests
- Atomic citizen deceased-status update on approval
- Death search, filters, approval history, and audit events
- Death workflow integration and authorization tests

### Phase 5 — Birth notification and registration (23 July 2026)

#### Added

- Scoped birth notification creation with parent and informant data
- Draft and submission workflow
- District review and transactional registration/child creation
- National approval, rejection, and correction-request actions
- Birth search and status filtering
- Approval history and birth workflow audit events
- Numeric parameterized routing
- Birth workflow integration and authorization tests

#### Fixed

- Added direct-record scope checks in addition to list filtering
- Added district filtering to registration results

### Phase 4 — Administration module (23 July 2026)

#### Added

- Permission-protected administration dashboard
- Searchable user listing and secure user creation
- Role assignment, account suspension, and reactivation
- Role-permission grant management
- Institution, district, chiefdom, and health-facility management
- Administrative audit logging and self-suspension prevention
- Administration integration, authorization, and manual tests

#### Fixed

- Database-dependent test execution now explicitly requires a running service

### Phase 3 — Authentication and authorization (23 July 2026)

#### Added

- Secure login/logout and cookie-only session handling
- CSRF protection for state-changing requests
- Five-attempt account lockout and hashed login-attempt metadata
- Database-derived permission and operational-scope loading
- Authentication and permission middleware
- Protected dashboard and read-only profile
- Seven fictional CLI-seeded development accounts
- Authentication architecture, security tests, and manual checklist

#### Security

- Session identifier regeneration after web login
- Generic authentication failure responses
- Prepared authentication queries and injection-oriented tests
- Audited successful login and logout events

### Phase 2 — Database architecture (23 July 2026)

#### Added

- Normalized 38-table MariaDB schema using InnoDB and `utf8mb4`
- Geographic, organization, RBAC, citizen, civil-event, certificate, API, and audit entities
- Explicit foreign keys, unique constraints, check constraints, and workflow/search indexes
- Fictional lookup seed data and conservative default role-permission mappings
- Database installation guide, ERD, data dictionary, and business rules
- Live database integration and integrity tests

#### Database changes

- Created and installed `easyhelp_db`
- Added 38 baseline tables and 102 foreign-key constraints
- Added fictional lookup data only; no users or civil records

#### Fixed

- Corrected preliminary table-count expectation after final entity design
- Removed redundant imports from the database integration test

### Phase 1 — Project foundation (23 July 2026)

#### Added

- Framework-free PHP bootstrap and namespace autoloading
- Layered configuration with ignored local overrides
- Secure PDO connection factory and database health reporting
- Front controller, request normalization, exact-match router, and route files
- Central error logging and controlled 404/500 responses
- Security response headers
- Reusable public layout and responsive health page
- HTML and JSON health endpoints
- Foundation automated and manual tests
- Architecture and setup documentation

#### Database changes

- None

#### Breaking changes

- None; this is the initial application foundation
# IAM completion increment — 2026-09-07 (in progress)

- Revalidated running MySQL; implemented employment eligibility and live session permission refresh.
- Added MFA migration, encrypted TOTP service and challenge interface; mandatory activation and recovery remain pending.
- Removed academic/fictional wording from service pages; retained sample-data provenance in documentation.
- See docs/testing/iam-completion-progress.md for remaining requirements.
