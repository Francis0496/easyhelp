# Phase 5 Birth Workflow Test Record

Date: 23 July 2026

## Automated results

- Birth workflow tests: 7 passed, 0 failed
- PHP syntax: passed
- Phase 1–4 regression suite: passed at final verification

## Birth cases

- Missing/invalid notification input rejected
- Facility-scoped fictional draft created
- Out-of-scope facility rejected
- Draft submitted
- Duplicate submission rejected
- District review created child and registration transactionally
- National approval recorded
- Approval and audit histories verified
- Generated test notification, citizens, informant, registration, history, and audit rows cleaned up

## HTTP results

- Health-facility officer birth list: HTTP 200
- Health-facility officer create form: HTTP 200
- Public user birth list: HTTP 403

## Defects found and fixed

1. Birth route insertion initially failed due Windows line-ending matching; routes were inserted at the parsed final closure and rechecked.
2. Registration list and direct detail access initially lacked complete scope filtering. Explicit district/facility authorization was added before browser testing.

