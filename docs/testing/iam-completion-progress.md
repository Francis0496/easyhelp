# IAM completion — 7 September 2026

Status: partially implemented. This is not a complete IAM acceptance report.

## Implemented in this increment

- Staff authentication requires an active employment profile and active institution. Public-only accounts retain public access.
- Existing authenticated sessions recheck account status, employment dates, and current permissions.
- Non-national record-page access requires a district assignment.
- Authorized birth, death, and citizen page requests produce RECORD_ACCESS audit events without recording search values.
- TOTP enrollment and challenge routes exist with AES-256-GCM encrypted secrets, replay rejection, five-attempt lockout, and CSRF protection.
- Migration 003 adds user_mfa. Run `C:\xampp\php\php.exe database/apply-iam-security.php` after the earlier migrations on another installation.
- Migration 005 adds `iam_requests` and `access_reviews`. Departmental organization administrators can submit CREATE/MODIFY/SUSPEND/REACTIVATE/TERMINATE account requests, with central approval and transactional execution.
- Periodic access review campaigns capture employee role/permission snapshots with reviewer decisions (CONFIRMED/MODIFY_REQUESTED/REVOKE_REQUESTED) and audit logging.
- Visible academic/fictional wording was replaced with service and privacy language. Sample-data provenance remains in setup documentation; certificate output retains its non-government status notice.

## MFA activation dependency

Set EASYHELP_MFA_KEY to a base64-encoded cryptographically random 32-byte encryption key in the server environment and EASYHELP_MFA_REQUIRED=true. The key must be backed up securely and must not enter source control. Mandatory MFA is disabled until this deployment configuration is supplied. Recovery/reset governance is not implemented yet; do not enable mandatory MFA broadly until recovery is available and tested.

## Remaining work

- Agency-specific Immigration/Police workflows and permission profiles.
- MFA recovery and full enrollment/challenge integration tests.
- Explicit national-scope permissions and complete facility/list/object-scope reconciliation.
- Successful record-view auditing (current middleware records an authorized page request, not confirmed data retrieval).
- Uniform suppression of small statistics, including chart widths and totals.
- Browser/viewport acceptance testing and complete requirements traceability.

Existing Phase 18F visual changes remain separate unfinished work. No commits or pushes were made for this increment.
