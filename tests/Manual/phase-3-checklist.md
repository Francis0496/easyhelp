# Phase 3 Manual Test Checklist

1. Start Apache and MariaDB.
2. Run `database/seed_development_users.php`.
3. Open `http://localhost/easyhelp/login`.
4. Sign in as `district.registrar` with the documented development password.
5. Confirm the dashboard lists district-registrar permissions and one district scope.
6. Open `/easyhelp/profile` and confirm the fictional account details.
7. Sign out and confirm `/easyhelp/dashboard` redirects to login.
8. Submit five incorrect passwords and confirm the correct password is temporarily rejected.
9. Confirm invalid/missing CSRF submissions return HTTP 419.
10. Sign in with a statistics account and confirm administrative permissions are absent.

Expected result: authentication, logout, lockout, CSRF, protected routes, permission grants, and assigned scopes behave as documented.
