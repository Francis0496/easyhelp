# Phase 5 Manual Test Checklist

1. Sign in as `facility.officer`.
2. Open `/easyhelp/births/create`.
3. Enter fictional child, parent, and informant information.
4. Save a draft and confirm its generated notification number.
5. Submit it; confirm a second submission is rejected.
6. Sign in as `district.registrar`, open the submitted notification, and accept it.
7. Confirm a child citizen and `UNDER_REVIEW` registration were created.
8. Sign in as `national.registrar` and approve the registration.
9. Repeat with another fictional record and test rejection/correction-reason validation.
10. Search by notification number/name and filter status.
11. Confirm users outside the assigned facility/district cannot view the record.
12. Confirm public users receive HTTP 403.
13. Inspect `approval_history` and `audit_logs`.

