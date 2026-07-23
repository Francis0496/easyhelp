# Phase 9 manual browser checklist

1. Sign in as `agency.officer` with the documented development password.
2. Open `/agency`; confirm the assigned fictional agency is shown.
3. Submit a malformed certificate number; confirm field-level server validation prevents verification.
4. Submit a valid issued certificate number with a purpose of at least ten characters.
5. Confirm the result contains only outcome, certificate number/type, masked holder name, registration date, and issue date.
6. Confirm the request appears in history with agency, officer, purpose, reference, and outcome.
7. Sign in as `public.user` and open `/agency`; confirm HTTP 403.
8. Change the posted agency identifier to an unassigned value; confirm the request is rejected.
9. Confirm refreshing the result page does not repeat the POST.
