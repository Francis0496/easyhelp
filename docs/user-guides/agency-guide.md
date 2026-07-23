# Government agency guide

## Portal

Sign in with an assigned agency account and open `/agency`. Enter a certificate number, optional internal reference, and a 10–255 character purpose.

Results contain only outcome, certificate number/type, masked holder name, registration date, and issue date. Officers cannot browse complete civil records. History is restricted to assigned agencies.

## REST API

An administrator creates the client, grants scopes, and issues a one-time bearer token. Send JSON to `/api/v1/verify/*` with:

```http
Authorization: Bearer <token>
Content-Type: application/json
```

Responses contain a UUID `request_id`. Missing credentials return 401, missing scopes 403, invalid JSON 400, invalid fields 422, and rate-limit excess 429. See `docs/api/README.md`.

## Agency responsibilities

- Request only information required for an authorized purpose.
- Protect and rotate credentials.
- Do not attempt to reconstruct a complete citizen record.
- Retain the API request ID for support and audit correlation.
- Stop using and revoke a credential suspected of compromise.
