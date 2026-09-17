# Phase 19D — Agency-Specific Workflows, Access Auditing, and Statistical Privacy

Date: 17 September 2026
Status: Completed
Author: Lead Software Architect & Senior Engineer

---

## 1. Objectives and Scope

Phase 19D focused on three essential pillars for civil registration integrity, cross-agency interoperability, and privacy preservation in Sierra Leone:

1. **Agency-Specific Verification Workflows (Immigration & Police Desks)**:
   - Provide dedicated verification interfaces and backend business logic tailored for the **Sierra Leone Immigration Department** (`EH-AGENCY-IMM`) and the **Sierra Leone Police** (`EH-AGENCY-SLP`).
   - Implement **Immigration Lineage Verification** to corroborate parent-child descent for passport issuance and citizenship determination without revealing extraneous personal details.
   - Implement **Immigration Birth & Age Verification** matching birth registration numbers with applicant dates of birth.
   - Implement **Police Criminal Investigation Deceased Verification** to establish deceased/living status and official cause of death classification.
   - Implement **Police Age & Juvenile Confirmation** to ascertain legal age thresholds for criminal prosecution and protective juvenile custody.
   - Enforce strict agency assignment boundaries so agencies cannot execute workflows outside their statutory mandate.

2. **Confirmed Record Retrieval Auditing (`RECORD_VIEW`)**:
   - Establish high-fidelity access auditing by logging `RECORD_VIEW` audit events only when a user successfully retrieves and views a specific record (rather than mere HTTP route access).
   - Covered entities: `birth_notifications`, `death_notifications`, `citizens`, and `certificates`.
   - Ensures an indisputable compliance trail for all civil record viewings.

3. **Uniform Statistical Privacy Protection**:
   - Protect civil registration statistics against reverse-engineering and deductive identification.
   - Enforce privacy threshold suppression (`<3`) on reporting metrics cards and CSV exports.
   - Implement `ReportService::calculateBarWidth()` to assign a uniform 4% bar width to all counts below threshold, preventing mathematical deduction of small cell counts from visual CSS percentage widths.

---

## 2. Database Changes

### Migration 007 (`database/migrations/007_agency_workflows.sql`)
- Added `verification_type` column to `certificate_verifications`:
  ```sql
  ALTER TABLE certificate_verifications
  ADD COLUMN IF NOT EXISTS verification_type VARCHAR(50) NOT NULL DEFAULT 'CERTIFICATE';
  CREATE INDEX IF NOT EXISTS idx_cert_verif_type ON certificate_verifications(verification_type);
  ```
- Seeded demonstration institutions and agencies:
  - `EH-AGENCY-IMM`: Sierra Leone Immigration Department
  - `EH-AGENCY-SLP`: Sierra Leone Police
- Fictional accounts seeded in `database/seed_development_users.php`:
  - `immigration.officer` (Role: `agency_officer`, Agency: `EH-AGENCY-IMM`)
  - `police.officer` (Role: `agency_officer`, Agency: `EH-AGENCY-SLP`)
- Applied to both active development database `easyhelp_db` and test environment runner `tests/Support/isolated_database.php`.

---

## 3. Implementation Details

### A. Agency Verification Service & Validators
- [`app/Validators/AgencyVerificationValidator.php`](file:///C:/xampp/htdocs/easyhelp/app/Validators/AgencyVerificationValidator.php):
  - `validateCertificate()`: General certificate verification.
  - `validateImmigrationLineage()`: Child number, parent number, minimum 10-character official purpose.
  - `validateImmigrationAge()`: Registration number, candidate date of birth, purpose.
  - `validatePoliceDeceased()`: Citizen identifier or national ID, purpose.
  - `validatePoliceAge()`: Citizen identifier or birth registration, candidate DOB, purpose.
- [`app/Services/AgencyVerificationService.php`](file:///C:/xampp/htdocs/easyhelp/app/Services/AgencyVerificationService.php):
  - Strict scope checking (`EH-AGENCY-IMM` vs `EH-AGENCY-SLP`).
  - Safe, privacy-preserving outcomes (`CONFIRMED`, `UNCONFIRMED`, `NOT_FOUND`, `AGE_MISMATCH`, `UNDER_AGE`, `ADULT`).
  - Immutable audit logging with HMAC hashing of requester IP and user agent.
  - Type-aware verification history.

### B. User Interface
- [`views/agency/index.php`](file:///C:/xampp/htdocs/easyhelp/views/agency/index.php):
  - Dynamic desk tabs: General Certificate Verification, Immigration Department Desk, Police Service Desk.
  - Sub-workflow selection for specific queries.
  - Structured, privacy-conscious verification outcome display cards.
  - History table with verification type badges (`CERTIFICATE`, `LINEAGE_VERIFY`, `BIRTH_AGE_VERIFY`, `DECEASED_CHECK`, `AGE_CONFIRM`).

### C. Confirmed Access Auditing
- Inserted `RECORD_VIEW` audit log rows in:
  - `BirthController::show()` for `birth_notifications`
  - `DeathController::show()` for `death_notifications`
  - `CitizenController::show()` for `citizens`
  - `CertificateController::show()` for `certificates`

### D. Statistical Privacy Controls
- `ReportService::calculateBarWidth()`:
  - 0 count -> 0%
  - 1 or 2 count -> 4% (suppressed indicator width)
  - $\ge 3$ -> $\text{round}((\text{count} / \text{max}) \times 100)\%$
- Applied in `views/reports/index.php` and `ReportService::csv()`.

---

## 4. Test Verification Summary

- **Agency Specialized Workflows Test** (`tests/Integration/agency_specialized_workflows_test.php`):
  - 13 passed, 0 failed.
- **Statistical Privacy and Access Audit Test** (`tests/Integration/statistical_privacy_and_access_audit_test.php`):
  - 7 passed, 0 failed.
- **Isolated Regression Suite** (`tests/run-isolated-regression.php`):
  - Complete test run across all regression suites with 100% pass rate.
