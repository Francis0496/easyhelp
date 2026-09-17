# User Guide: Password Reset & MFA Recovery

This guide explains how users can reset forgotten passwords, how staff can use emergency MFA recovery codes, and how administrators manage MFA resets.

---

## 1. Password Reset Workflow

### Requesting a Reset Link

1. Visit the sign-in page at [`/login`](http://localhost/easyhelp/login).
2. Click the **Forgot password?** link (or navigate directly to [`/forgot-password`](http://localhost/easyhelp/forgot-password)).
3. Enter your registered username or email address.
4. Click **Generate reset link**.
5. To protect account privacy and prevent user enumeration, the system returns a generic confirmation message regardless of whether the account exists.
6. In this local demonstration environment, the generated reset link is displayed directly on the confirmation screen.

### Setting a New Password

1. Click the provided password reset link (e.g. `/reset-password?token=...`).
2. The link is valid for **60 minutes** and can only be used once.
3. Enter your new password (minimum 12 characters) and re-type to confirm.
4. Click **Update password**.
5. Once updated:
   - Your password hash is updated using secure `password_hash()`.
   - Any active account lockouts or failed login attempt counters are reset.
   - The token is permanently marked as consumed.
   - You are redirected to the sign-in page with a confirmation notice.

---

## 2. Multi-Factor Authentication (MFA) Recovery

### Saving Recovery Codes During Setup

1. When configuring two-factor authentication on `/mfa`, scan or enter the secret setup key in your authenticator app (e.g., Google Authenticator).
2. Enter the six-digit code from your app to confirm enrollment.
3. Upon first confirmation, the system generates **8 single-use emergency recovery codes** formatted as `XXXX-XXXX`.
4. Copy and store these codes in a secure, offline password manager or encrypted file.

### Signing In With a Recovery Code

If you lose your phone, change devices, or cannot access your authenticator app:
1. Navigate to [`/mfa`](http://localhost/easyhelp/mfa).
2. Click **Lost access to your authenticator? Use a recovery code** (or visit [`/mfa/recover`](http://localhost/easyhelp/mfa/recover)).
3. Enter one of your unused recovery codes (e.g. `A1B2-C3D4`).
4. Click **Verify recovery code**.
5. The code is verified and immediately consumed. You are granted access to your workspace.
6. Remember to re-configure your authenticator app from your profile page if you have changed devices.

---

## 3. Administrative MFA Reset

If a staff member loses access to their authenticator device and has exhausted all recovery codes, a central administrator can reset their MFA enrollment:

1. Sign in as a **Super Administrator** or an administrator with `users.suspend` or `users.create` permissions.
2. Navigate to **Governance → Administration → User accounts** ([`/admin/users`](http://localhost/easyhelp/admin/users)).
3. In the user table, identify the affected user account (indicated by the `Configured` MFA badge).
4. Click **Reset MFA** and confirm the dialog.
5. The system clears the user's enrolled authenticator configuration and remaining recovery codes.
6. The event is recorded in the audit log (`USER_MFA_RESET`) and an in-system notification is dispatched to the user.
7. Upon the user's next sign-in, they will be prompted to enroll a new authenticator device.
