# EasyHelp Database Data Dictionary

All tables use InnoDB and `utf8mb4_unicode_ci`. Unless stated otherwise, identifiers are unsigned auto-increment keys and operational tables include creation/update timestamps.

## Geography and organizations

| Table | Purpose | Key relationships and rules |
|---|---|---|
| `districts` | District lookup | Unique code and name |
| `chiefdoms` | Chiefdom lookup | Belongs to district; unique code and district/name |
| `towns` | Town/village lookup | Belongs to chiefdom; unique chiefdom/name |
| `institutions` | Common registry, facility, agency, and statistics organization | Optional district; unique code/name; controlled type/status |
| `health_facilities` | Health-specific institution attributes | One-to-one institution; optional chiefdom/town; unique facility code |
| `government_agencies` | Agency-specific institution attributes | One-to-one institution; purpose and status |

## Identity, access, and scope

| Table | Purpose | Key relationships and rules |
|---|---|---|
| `users` | Staff/public application accounts | Unique username/email; hashed password; institution; lockout/status metadata; soft disable field |
| `roles` | Named permission bundles | Unique machine name; system-role flag |
| `permissions` | Granular capabilities | Unique dotted name; indexed module |
| `user_roles` | Many-to-many user role assignment | Assignment actor and timestamp |
| `role_permissions` | Many-to-many permission grants | Composite primary key |
| `user_districts` | Authorized district scope | User/district composite primary key |
| `user_health_facilities` | Authorized facility scope | User/facility composite primary key |
| `user_government_agencies` | Authorized agency scope | User/agency composite primary key |
| `login_attempts` | Authentication attempt evidence | Hashed identifier/IP/user agent; success flag; time indexes |
| `password_reset_tokens` | One-time reset credentials | Token hash only; expiry and use timestamp |

## Citizens and civil events

| Table | Purpose | Key relationships and rules |
|---|---|---|
| `citizens` | Central person profile | Unique citizen number; name/date/location search indexes; deceased state consistency |
| `citizen_relationships` | Parent, child, spouse, guardian, or other link | Both sides reference citizens; no self-links; valid date range |
| `informants` | Event informant snapshot with optional citizen link | Identity document retains only non-sensitive last four characters |
| `birth_notifications` | Facility/registrar birth notice | Unique number; parents/informant/location; submission workflow |
| `birth_records` | Authoritative birth registration | Unique registration, notification, and child; approval integrity; district/status indexes |
| `death_causes` | Privacy-aware cause/category lookup | Unique code; category index |
| `death_notifications` | Facility/registrar death notice | Unique number; deceased details, cause, informant, workflow |
| `death_records` | Authoritative death registration | Unique registration, notification, and deceased citizen; approval integrity |
| `supporting_documents` | Metadata for protected uploaded evidence | Exactly one explicit owner; hash, MIME, size, randomized stored name |
| `approval_history` | Append-oriented workflow history | Exactly one birth/death record; actor, transition, comments |
| `registration_corrections` | Controlled amendment requests | Exactly one birth/death record; JSON-intended requested changes, review/application lifecycle |

## Certificates and verification

| Table | Purpose | Key relationships and rules |
|---|---|---|
| `certificates` | Issued birth/death certificate lifecycle | Unique number/token hash; exactly one matching record; revocation integrity; self-reference for reissue |
| `certificate_requests` | Public or authenticated request tracking | Unique request/tracking hash; optional matching record; status and review metadata |
| `certificate_verifications` | Minimal public/agency/API verification history | Channel/outcome, optional certificate/agency/user, hashed requester metadata |

## API interoperability

| Table | Purpose | Key relationships and rules |
|---|---|---|
| `api_scopes` | Available verification capabilities | Unique scope name and activation status |
| `api_clients` | Agency integration identity | Unique public identifier, rate limit, status, creator |
| `api_client_scopes` | Client scope grants | Client/scope composite primary key; granting user |
| `api_tokens` | Revocable client credentials | Hash and safe prefix only; expiry/status/use metadata |
| `api_access_logs` | API request evidence | UUID request ID; endpoint/status/timing and hashed request metadata |

## Operations

| Table | Purpose | Key relationships and rules |
|---|---|---|
| `notifications` | In-system user messages | User, type, optional safe action URL, read timestamp |
| `system_settings` | Typed application settings | Unique key; optional updating user; public flag |
| `audit_logs` | Append-oriented security/business evidence | Optional actor; event/entity/action/outcome; before/after JSON-intended text; request correlation |

## Sensitive columns

- `users.password_hash`: output of PHP `password_hash()`, never plaintext.
- All `*_token_hash`: SHA-256/HMAC or stronger keyed design selected by the implementing service; never plaintext.
- `*_ip_hash`, `*_user_agent_hash`: privacy-reduced correlation values.
- `supporting_documents.storage_path`: internal protected storage reference; never returned publicly.
- `audit_logs.before_data` and `after_data`: allowlisted/redacted snapshots only; never passwords or token values.

## Intentional exclusions

- No separate `parents` table: a parent is a citizen relationship.
- No unrestricted response-body column in API logs.
- No plaintext API credential or certificate-verification-token column.
- No general hard-delete marker on approved civil records; archival and controlled corrections preserve history.

