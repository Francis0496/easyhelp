# Phase 8 Certificate Test Record

Date: 23 July 2026

## Results

- Certificate lifecycle tests: 7 passed, 0 failed
- Public verification page: HTTP 200
- Public certificate-request page: HTTP 200
- Public request-status page: HTTP 200
- National registrar management page: HTTP 200
- Public user management page: HTTP 403

Cases:

- Unapproved/missing record issuance rejected
- Approved birth certificate issued
- Token length/hash verified
- Duplicate active issuance rejected
- Privacy-limited valid verification
- Revoked verification outcome
- Reissue parent history and supersession
- Public request and one-time tracking
- Generated certificate, request, registration, citizen, history, and verification data cleaned up

## Defect fixed

Self-referential reissue history required child-before-parent certificate cleanup. The test cleanup order was corrected.

