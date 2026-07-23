# Phase 3 Authentication and Authorization Test Record

Date: 23 July 2026

## Results

| Check | Result |
|---|---|
| PHP syntax | Passed |
| CSRF token generation and verification | Passed |
| Invalid password rejection/logging | Passed |
| Five-attempt account lockout | Passed |
| Locked account rejection | Passed |
| Expired-lock recovery | Passed |
| Valid login | Passed |
| Permission allow/deny | Passed |
| District scope loading | Passed |
| SQL-injection-style identifier | Passed |
| Logout invalidation | Passed |
| Login form and 64-character CSRF token over HTTP | Passed |
| Protected profile with authenticated session | Passed |

Security suite: 9 passed, 0 failed.

## Defects found and fixed

1. A quoting typo in the injection-oriented test caused a parse error and was corrected.
2. Lock-expiry comparison was moved into MariaDB using `locked_until <= NOW()` to avoid application/server time-comparison ambiguity.
3. CLI tests print progress before valid login; session regeneration now avoids emitting a CLI-only headers warning while still regenerating normally before web responses.

## Known limitations

- Password reset email delivery and optional two-step verification are not implemented.
- Development accounts share a documented local-only password and must never be deployed unchanged.
- The application audit hashing key remains a tracked local-development placeholder and must be overridden in `config/local.php` for any non-local environment.

