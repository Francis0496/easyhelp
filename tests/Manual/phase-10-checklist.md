# Phase 10 manual checklist

1. Sign in as `super.admin` and open `/admin/api-clients`.
2. Create a client for the fictional agency with only `certificate.birth.verify`.
3. Issue a short-lived token and copy the one-time value.
4. POST JSON to `/api/v1/verify/birth-certificate` with the bearer token, certificate number, and purpose.
5. Confirm HTTP 200, a UUID `request_id`, and privacy-limited `data`.
6. Call a death endpoint with the same token and confirm HTTP 403.
7. Submit malformed JSON and confirm HTTP 400.
8. Omit `Content-Type: application/json` and confirm HTTP 415.
9. Exceed the configured per-minute limit and confirm HTTP 429.
10. Revoke the token and confirm subsequent calls return HTTP 401.
11. Confirm `api_access_logs` contains request metadata hashes, status, outcome, and duration but no token or plaintext body.
