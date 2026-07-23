# Phase 4 Manual Test Checklist

1. Sign in as `super.admin`.
2. Open `/easyhelp/admin`; confirm all summary cards render.
3. Create a fictional user with a unique username/email and strong temporary password.
4. Confirm the role appears and the password is not visible.
5. Try the same username again; confirm a safe duplicate error.
6. Suspend and reactivate the test account.
7. Confirm the current administrator cannot suspend themselves.
8. Open Roles and Permissions and save a non-critical role mapping.
9. Add fictional district, chiefdom, institution, and facility values with unique codes.
10. Check `audit_logs` for each successful mutation.
11. Sign in as `district.registrar`; confirm `/easyhelp/admin` returns HTTP 403.
12. Submit a mutation without a valid CSRF token; confirm HTTP 419.

