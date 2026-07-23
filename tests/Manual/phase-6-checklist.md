# Phase 6 Manual Test Checklist

1. Sign in as `facility.officer`.
2. Create a fictional death notification.
3. Test a future death date and a birth date later than death.
4. Mark it medically certified without a cause and confirm validation.
5. Save and submit the valid draft.
6. Confirm duplicate submission is rejected.
7. Sign in as `district.registrar` and accept the notification.
8. Confirm an `UNDER_REVIEW` death registration exists.
9. Sign in as `national.registrar` and approve it.
10. Confirm the citizen is marked `DECEASED`.
11. Repeat with fictional data to test rejection and correction reasons.
12. Confirm public and out-of-scope users receive HTTP 403.
13. Inspect approval and audit histories.

