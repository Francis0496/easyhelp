# Government agency portal

Phase 9 provides an authenticated, permission-gated browser portal for officers assigned to active government agencies. It is a demonstration interface and is not an official government integration.

## Controls

- `agencies.verify` is required on every portal route.
- The selected agency must appear in the authenticated user's `user_government_agencies` scope.
- A valid EasyHelp certificate number and a 10–255 character purpose are mandatory.
- Results disclose only certificate outcome/type/number, masked holder name, registration date, and issue date.
- Every attempt, including not-found results, is written to `certificate_verifications`.
- IP addresses and user agents are HMAC-hashed before storage.
- A linked `AGENCY_VERIFICATION` audit event records the action without copying personal details.
- History queries are constrained to the officer's assigned agency IDs.

REST tokens, API scopes, rate limiting, and JSON endpoints are intentionally deferred to Phase 10.
