# Phase 19C — MFA Recovery, Administrative MFA Management, and Password Reset Workflow

Date: 16 September 2026  
Status: Complete for the bounded credential lifecycle, MFA recovery, and password reset scope.

## Completed

- **Password Reset Workflow**:
  - Public request form at `/forgot-password` accepting registered username or email.
  - Non-enumerating generic user feedback ("If an active account was found, password reset instructions have been generated") preventing account discovery.
  - Cryptographically secure 64-character token generation (`bin2hex(random_bytes(32))`) with SHA-256 hash persistence in `password_reset_tokens`.
  - 60-minute token expiration and hashed requester IP tracking (`requested_ip_hash`).
  - Automatic invalidation of previous unconsumed tokens upon requesting a new reset.
  - Reset form at `/reset-password?token=...` with token validation, expiry checks, and password complexity policy enforcement (minimum 12 characters).
  - Transactional completion: updates `users.password_hash`, sets `password_changed_at = NOW()`, resets `failed_login_count` and clears account locks, marks token as consumed (`used_at = NOW()`), and dispatches in-system security notification.
  - Token replay protection: consumed or expired tokens cannot be used.

- **MFA Recovery Codes**:
  - Additive, repeatable migration `database/migrations/006_mfa_recovery_codes.sql` creating `user_mfa_recovery_codes`.
  - Initial enrollment confirmation automatically generates 8 single-use recovery codes formatted as `XXXX-XXXX`.
  - Recovery codes are displayed clearly with strong guidance to save them securely.
  - Emergency authentication form at `/mfa/recover` allowing sign-in when the primary authenticator device is inaccessible.
  - Single-use enforcement: used recovery codes are marked with `used_at = NOW()` and permanently consumed.
  - Lockout clearance: valid recovery code usage resets failed attempt counters and clears lockout timers on `user_mfa`.

- **Administrative MFA Management**:
  - Added user management action at `/admin/users/mfa-reset` gated by `users.suspend` or `users.create`.
  - Central administrators can reset stranded or lost MFA enrollments directly from the user administration table (`/admin/users`).
  - Transactionally removes enrolled TOTP configuration in `user_mfa` and clears recovery codes in `user_mfa_recovery_codes`.
  - Sends security notification to user and logs `USER_MFA_RESET` in `audit_logs`.
  - User is prompted to re-enroll upon their next sign-in.

- **Audit Logging**:
  - Full audit trail captured in `audit_logs`:
    - `PASSWORD_RESET_REQUESTED`
    - `PASSWORD_RESET_COMPLETED`
    - `MFA_VERIFICATION` (TOTP challenge result)
    - `MFA_RECOVERY` (single-use recovery code usage result)
    - `USER_MFA_RESET` (administrative reset)

## Tests and Verification

- **20 focused integration tests** passed in `tests/Integration/password_reset_and_mfa_recovery_test.php` in an isolated test database:
  - Migration 006 repeatability
  - Non-existent user enumeration protection
  - Inactive user reset rejection
  - Valid user token generation and SHA-256 storage
  - Invalidation of previous unused tokens
  - Token validation returning active user details
  - Malformed token rejection
  - Expired token rejection
  - Minimum 12-character password policy enforcement
  - Complete password update, lockout clearance, and token consumption
  - Token reuse rejection
  - Audit logging of request and completion events
  - MFA enrollment secret generation and encryption
  - Recovery code generation upon initial TOTP confirmation
  - Invalid recovery code rejection
  - Valid recovery code verification and single-use consumption
  - Re-use rejection of consumed recovery codes
  - Unauthorized MFA reset rejection
  - Authorized administrative MFA reset clearing configurations and recovery codes
  - Re-enrollment capability following administrative reset
- **Full regression suite**: 26 of 26 test suites passed via `tests/run-isolated-regression.php`.
- **PHP syntax checks**: All PHP files checked with zero errors.

## How to Test Locally

1. **Test Password Reset Workflow**:
   - Navigate to [`/login`](http://localhost/easyhelp/login) and click **Forgot password?** (or visit [`/forgot-password`](http://localhost/easyhelp/forgot-password)).
   - Enter a registered username (e.g. `district.registrar`) and submit.
   - In the local demonstration banner, click the generated reset link.
   - Enter a new password (min 12 characters, e.g. `NewRegistrarPass2026!`), confirm, and submit.
   - Verify the login page opens with a success banner, and sign in with the new password.
2. **Test MFA Setup & Recovery Codes**:
   - Sign in with an account and visit [`/mfa`](http://localhost/easyhelp/mfa).
   - Enter the current 6-digit TOTP code generated from the displayed secret setup key.
   - Upon first confirmation, copy the 8 emergency recovery codes displayed on screen.
   - Visit [`/mfa/recover`](http://localhost/easyhelp/mfa/recover), enter one of the recovery codes (e.g. `A1B2-C3D4`), and submit.
   - Verify you are authenticated to the dashboard and that the code cannot be reused.
3. **Test Administrative MFA Reset**:
   - Sign in as Super Administrator ([`super.admin`](http://localhost/easyhelp/login)).
   - Navigate to [`/admin/users`](http://localhost/easyhelp/admin/users).
   - In the user table, locate an account with `Configured` MFA status and click **Reset MFA**.
   - Confirm the prompt; verify the success banner appears and the user's MFA status reverts to `None`.
