# Database Business Rules

## Authorization and scope

1. Users may have multiple roles.
2. Roles receive permissions through `role_permissions`; application authorization must never depend solely on a role name.
3. District, facility, and agency access is independently constrained through assignment tables.
4. An institution association does not automatically grant access to every record belonging to that institution.

## Civil records

1. Registration numbers and notification numbers are globally unique.
2. A notification may produce at most one corresponding registration record.
3. A citizen may have at most one birth record and at most one death record in this prototype.
4. Approved/certificate-issued/archived records require an approving user and approval timestamp.
5. Status transitions must be enforced by application services and recorded in `approval_history`.
6. Corrections reference exactly one birth or death record and preserve the reason, requested changes, decision, and application state.
7. A supporting document belongs to exactly one explicit notification or record.
8. Approved records are not normally hard-deleted.

## Citizens and relationships

1. Citizen numbers are unique.
2. A citizen cannot relate to themselves.
3. Relationship end dates cannot precede start dates.
4. Parents are citizens linked using typed relationships rather than duplicated in a separate parent entity.
5. Unknown or not-yet-linked parents remain nullable on a civil record until controlled matching is possible.
6. Duplicate prevention combines unique identifiers with application-level candidate matching; names and dates alone are not unique.

## Certificates and requests

1. Each certificate references exactly one matching record type.
2. Public QR/verification values are opaque tokens; only their hashes are stored.
3. Revoked certificates require a revoker, timestamp, and reason.
4. Reissues reference the previous certificate using `parent_certificate_id`.
5. Certificate request tracking tokens are stored only as hashes.
6. Public verification responses must be constructed from an allowlist and never expose the complete record.

## API and audit

1. API clients belong to a government agency and receive explicit scopes.
2. API token plaintext is displayed only at creation; only its hash and non-secret prefix are stored.
3. API clients and tokens are independently revocable.
4. Access logs store request metadata and hashes, not unrestricted sensitive request/response bodies.
5. Audit rows have no application-facing update/delete workflow.
6. Database privileges for the deployed application should deny ordinary alteration of audit history where practical.

## Time and privacy

1. Civil-event local dates/times remain separate from system-event timestamps.
2. The application timezone is `Africa/Freetown`.
3. Retention periods require policy/legal confirmation and are not guessed by this prototype.
4. Seed data must be fictional and clearly identified as demonstration data.

