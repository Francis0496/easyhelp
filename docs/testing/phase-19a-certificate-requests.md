# Phase 19A — Public certificate-request processing

Date: 16 September 2026
Status: Complete for the bounded request-processing scope. This is not overall platform completion.

## Completed

- Public submissions collect subject name, optional registration reference, applicant details, relationship and purpose, with server-side size/type validation.
- `/certificate-requests` provides a status-filtered, 25-row paginated staff queue; `/certificate-requests/{id}` provides details, internal notes and audit history.
- Existing `requests.manage` permission controls list, detail and mutation routes and is rechecked in the service. Its existing national registrar/super-administrator grants are unchanged.
- Approval additionally requires the matching `births.approve` or `deaths.approve` permission. The registration number is resolved server-side and must match the request's certificate type and an approved registration.
- Review progression: SUBMITTED → UNDER_REVIEW → APPROVED → READY → COLLECTED. Rejection is available during review; cancellation is available before collection. Closed requests cannot be reopened.
- Approval and collection require explicit staff confirmation of identity/entitlement checks conducted outside the application. This is an attestation, not automated identity proofing.
- An approved request uses the existing certificate issuance screen. Marking READY links the registration's active certificate; it does not create duplicate certificates. Collection rechecks that exact certificate and registration.
- Revoked/superseded certificates cannot be collected. Tracking displays a collection hold; staff cancel and review a new request for a replacement.
- Row locks and expected-status checks prevent stale/duplicate transitions. Request creation/audit and status-update/audit operations are transactional.
- Public tracking returns only the reference, type, status, dates and collection-hold indicator, not identities, contact details, registration IDs, certificates, internal notes or verification credentials.

## Database and installation

MariaDB 10.4.32 / PHP 8.2.12.

Existing installation:

```powershell
C:\xampp\php\php.exe database/apply-certificate-requests.php
```

The installer adds nullable `subject_name`, `registration_reference`, `certificate_id`, `fulfilled_at`, `collected_at`, and the certificate foreign key. Applied twice locally to verify repeatability. No existing requests were deleted or rewritten. Subject/reference are nullable for legacy records; new submissions require a subject name.

Clean installation: the changes are also in `database/schema.sql`. Existing IAM migration 003 remains separately required as documented. Migration 004 introduces no new permissions or default grants.

## Tests and outcomes

```powershell
C:\xampp\php\php.exe tests/Integration/certificate_request_workflow_test.php
C:\xampp\php\php.exe tests/run-isolated-regression.php
```

- 27 focused tests passed: birth/death lifecycles, validation/boundaries, authorization, suspended accounts, MFA gate, approval permission, CSRF, controller submission, matching records, stale/duplicate actions, terminal states, revocation, tracking privacy, escaping, pagination, legacy-preserving migration, and injected database failures.
- 223 existing checks passed across 24 suites. Some existing checks inspect source rather than exercising browser behavior; passing them is not proof of full security or usability.
- PHP syntax checks passed for all 138 PHP files; `git diff --check` found no whitespace errors.
- The first focused run found a test-fixture error: new fixture users had inherited PENDING status. Fixtures were corrected to ACTIVE; application authorization was not weakened.
- Database tests create uniquely named `easyhelp_test_requests_<random>` databases and remove only those databases at shutdown. Legacy suites contain broad cleanup SQL, so use the isolated runner rather than running them on `easyhelp_db`. Local working requests/civil records were not used for mutation tests.
- The regression runner refuses execution when `config/local.php` could override the isolated database selection.
- Browser inspection: signed-in request form, queue, and tracking at 320, 768, 1440px; review detail at 390px. No page-level horizontal overflow or out-of-viewport form controls measured on these surfaces; desktop main content begins at the 278px sidebar boundary. Viewport override was reset after checking.
- Browser inspection of existing requests was read-only. Full lifecycle and failure paths were exercised in isolated automated integration tests, not by changing existing requests in the browser.
- Existing XAMPP CLI warning: OpenSSL is loaded twice. It does not prevent the passing tests; no php.ini changes were made.

## How to test locally

1. As a public visitor, open `/certificate-request` and submit only fictional test details. Save the tracking token.
2. Sign in as an existing national registrar or super administrator. Open **Certificate requests** in the sidebar and select the new request.
3. Choose **Start review**, enter an internal note and confirm.
4. Check the subject and applicant's entitlement. Choose **Approve request**, enter an approved registration number of the matching type, add a note and tick the identity/entitlement confirmation.
5. In **Certificates**, issue the linked registration's certificate if an active one does not already exist.
6. Return to the request and mark it ready. Check `/request-status` with the applicant's token: it should explain collection readiness, without internal details.
7. After checking the collector's identity/entitlement, confirm collection. Tracking should show COLLECTED; further updates should be refused.
8. Repeat with rejection, cancellation, missing confirmation, wrong registration type and revoked certificate. Invalid actions should leave status unchanged.

## Known limitations / next work

- No email/SMS delivery, payment, identity-document upload, automatic entitlement decision or public certificate download is introduced.
- Collection logistics and identity/entitlement rules must be provided by the responsible institution; the software does not invent legal requirements.
- The queue is not department- or district-scoped: it uses the existing centrally granted `requests.manage` permission. Delegated IAM and full scope reconciliation remain separate work.
- Existing requests without a subject require staff confirmation during review. Audit events stored under legacy request numbers are included in history.
- Full-platform responsive testing, MFA recovery/password reset, access reviews, agency-specific workflows, record-access auditing and statistical privacy remain pending.
- No commits or pushes were performed.

## Files

Created:

- `app/Controllers/CertificateRequestController.php`
- `app/Services/CertificateRequestService.php`
- `database/migrations/004_certificate_request_workflow.sql`
- `database/apply-certificate-requests.php`
- `views/registrar/certificates/requests.php`
- `views/registrar/certificates/request.php`
- `tests/Support/isolated_database.php`
- `tests/Integration/certificate_request_workflow_test.php`
- `tests/run-isolated-regression.php`
- `docs/testing/phase-19a-certificate-requests.md`
- `docs/user-guides/certificate-request-processing.md`

Modified:

- `app/Controllers/CertificateController.php`
- `app/Services/CertificateService.php`
- `app/Validators/CertificateValidator.php`
- `database/schema.sql`
- `routes/web.php`
- `views/components/navigation.php`
- `views/registrar/certificates/index.php`
- `views/public/certificate-request.php`
- `views/public/request-status.php`
- `tests/Integration/certificate_lifecycle_test.php`
- `docs/planning/progress-checklist.md`
- `README.md`
- `CHANGELOG.md`

Other pre-existing uncommitted changes were preserved. Suggested commit: `feat(certificates): complete public request review and collection workflow`.
