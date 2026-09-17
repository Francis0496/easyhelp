# Government agency guide

## Overview

The EasyHelp Agency Portal (`/agency`) enables authorized external public bodies to verify civil registration facts under statutory mandates while strictly enforcing data minimization. Officers cannot browse full civil registers, view raw medical records, or inspect unrelated personal data.

All verifications require an authenticated agency officer account, an active statutory assignment, and an official verification purpose (minimum 10 characters).

---

## 1. Agency Desks and Workflows

### A. General Certificate Verification Desk
Available to all authorized government agencies.
- **Purpose**: Verify the authenticity and current validity of a civil birth or death certificate.
- **Inputs**:
  - Certificate Number (e.g., `BIRT-2026-...` or `DEAT-2026-...`).
  - Internal File / Reference Number (optional).
  - Official Verification Purpose (minimum 10 characters).
- **Result Disclosed**: Validity status (`VALID`, `REVOKED`, `NOT_FOUND`), certificate type, masked holder name (e.g., `S**** S****`), registration date, and original issue date.

### B. Sierra Leone Immigration Department Desk (`EH-AGENCY-IMM`)
Restricted to officers assigned to the Sierra Leone Immigration Department.
- **Lineage Verification Workflow (Citizenship & Passport Eligibility)**:
  - **Purpose**: Confirm parent-child descent when processing passport applications or nationality documentation.
  - **Inputs**: Child Citizen Number (`EH-CIT-...`), Parent Citizen Number (`EH-CIT-...`), and Verification Purpose.
  - **Result Disclosed**: Verification outcome (`CONFIRMED`, `UNCONFIRMED`, `NOT_FOUND`), relationship type (`MOTHER`, `FATHER`), and citizenship corroboration status.
- **Birth & Age Verification Workflow**:
  - **Purpose**: Corroborate birth records and applicant date of birth without disclosing maternal or clinical details.
  - **Inputs**: Birth Registration Number (`BR-2026-...`), Candidate Date of Birth (`YYYY-MM-DD`), and Verification Purpose.
  - **Result Disclosed**: Outcome (`CONFIRMED`, `AGE_MISMATCH`, `NOT_FOUND`), registered birth date, place of birth, and record status.

### C. Sierra Leone Police Service Desk (`EH-AGENCY-SLP`)
Restricted to officers assigned to the Sierra Leone Police.
- **Criminal Investigation Deceased Status Verification**:
  - **Purpose**: Confirm if a person of interest, suspect, victim, or missing person is legally registered as deceased.
  - **Inputs**: Citizen Identifier (`EH-CIT-...`) or National ID Number, and Verification Purpose.
  - **Result Disclosed**: Outcome (`DECEASED`, `NOT_DECEASED`, `NOT_FOUND`), death date (if deceased), and high-level cause category (medical/coroner notes are never disclosed).
- **Age & Juvenile Confirmation Workflow**:
  - **Purpose**: Confirm chronological age for juvenile justice diversion, juvenile court jurisdiction, or adult criminal prosecution.
  - **Inputs**: Citizen Identifier or Birth Registration Number, Candidate Date of Birth (`YYYY-MM-DD`), and Verification Purpose.
  - **Result Disclosed**: Outcome (`ADULT`, `JUVENILE`, `AGE_MISMATCH`, `NOT_FOUND`), calculated chronological age in completed years, and legal classification (Adult $\ge 18$ years, Juvenile $< 18$ years).

---

## 2. Verification History & Audit Trail

Every verification query is immutably logged:
- **Verification History**: Accessible on `/agency`, scoped exclusively to the officer's assigned agency. Displays date, verification type (`CERTIFICATE`, `LINEAGE_VERIFY`, `BIRTH_AGE_VERIFY`, `DECEASED_CHECK`, `AGE_CONFIRM`), reference number, purpose, and outcome.
- **Immutable Audit Trail**: Logs requester user ID, agency ID, outcome, and HMAC-SHA256 hashes of client IP addresses and user agents to prevent surveillance exposure while ensuring forensics traceability.

---

## 3. REST API Interoperability

For programmatic agency integration, administrators provision API clients with dedicated bearer tokens. See `docs/api/README.md` for endpoint specifications:
- `POST /api/v1/verify/certificate`
- `POST /api/v1/verify/birth`
- `POST /api/v1/verify/death`
- `POST /api/v1/verify/deceased`
- `POST /api/v1/verify/age`
- `POST /api/v1/verify/lineage`

---

## 4. Agency Responsibilities & Code of Conduct

- **Statutory Purpose**: Request only records strictly required for official statutory duties.
- **Non-Reconstruction**: Do not attempt batch queries or algorithmic reconstruction of complete citizen profiles.
- **Credential Protection**: Maintain confidentiality of user accounts and API bearer tokens. Report suspected compromise immediately to the Super Administrator.
