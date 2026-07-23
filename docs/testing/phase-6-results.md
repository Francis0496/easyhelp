# Phase 6 Death Workflow Test Record

Date: 23 July 2026

## Results

- Death workflow tests: 7 passed, 0 failed
- Facility officer list: HTTP 200
- Facility officer form: HTTP 200
- Public user list: HTTP 403

Cases:

- Invalid/future death date rejected
- Scoped fictional draft created
- Out-of-scope facility rejected
- Duplicate submission rejected
- District review created citizen and registration
- National approval marked citizen deceased atomically
- Approval and audit history verified
- Generated test records cleaned up

## Security

- Cause information remains behind authentication and `deaths.view`.
- Direct URL access repeats district and facility checks.
- State changes use CSRF tokens, prepared statements, and transactions.

