# EasyHelp REST API v1

This local dissertation prototype exposes purpose-bound, read-only verification endpoints. It is not an official government API.

## Authentication

Administrators create a client and issue a token at `/admin/api-clients`. The token is displayed once and stored only as a SHA-256 hash. Send it as:

```http
Authorization: Bearer eha_<opaque-token>
Content-Type: application/json
```

Tokens expire, can be revoked, inherit only their client's active scopes, and are subject to the client's rolling per-minute limit.

## Response envelope

Successful responses contain `request_id` and `data`. Errors contain `request_id` and an `error` object with `code` and `message`. Responses use `Cache-Control: no-store`.

## Endpoints

| Endpoint | Required scope | Required JSON fields |
| --- | --- | --- |
| `POST /api/v1/verify/birth-certificate` | `certificate.birth.verify` | `certificate_number`, `purpose` |
| `POST /api/v1/verify/death-certificate` | `certificate.death.verify` | `certificate_number`, `purpose` |
| `POST /api/v1/verify/birth-existence` | `birth.exists` | `registration_number`, `purpose` |
| `POST /api/v1/verify/birth-age` | `birth.age.verify` | `registration_number`, `claimed_date_of_birth`, `purpose` |
| `POST /api/v1/verify/death-status` | `death.status.verify` | `national_id_number`, `purpose` |
| `POST /api/v1/verify/parent-child` | `relationship.parent_child.verify` | `parent_national_id`, `child_national_id`, `purpose` |

`purpose` must contain 10–255 characters.

Example:

```http
POST /easyhelp/api/v1/verify/birth-certificate
Authorization: Bearer eha_example
Content-Type: application/json

{"certificate_number":"BCERT-2026-ABC1234567","purpose":"Authorized identity eligibility check"}
```

Certificate responses expose only validity/outcome, type, certificate number, masked holder name, registration date, and issue date. Match endpoints normally return booleans rather than source civil-record values.

## Status codes

- `200` completed verification, including privacy-safe non-match outcomes
- `400` malformed JSON
- `401` missing, malformed, expired, revoked, or unknown token
- `403` client lacks the required scope
- `415` request is not JSON
- `422` validation failed
- `429` client rate limit exceeded
- `500` generic internal failure

Every request receives a UUID and is written to `api_access_logs`. Bodies and IP addresses are HMAC-hashed; plaintext request bodies and bearer tokens are never logged.
