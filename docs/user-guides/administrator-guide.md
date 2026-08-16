# Administrator guide

## Responsibilities

The super administrator manages users, permissions, institutions, API clients, and system oversight. Administrative actions are permission-protected, CSRF-protected, validated, and audited.

## Users

Open `/admin/users` to create accounts, assign a role and institution, and activate or suspend users. Do not reuse the shared development password outside local demonstrations.

## Roles and permissions

Open `/admin/roles`. Grant the minimum permissions required. District, facility, and agency assignments independently constrain data scope.

## Institutions and references

Open `/admin/references` to maintain institutions, districts, chiefdoms, and health facilities. Reference identifiers are validated server-side.

## Organizational IAM

Open `/admin/iam` to create departments and positions, link each staff account to its organization, employee number, department, position, supervisor, dates, and employment status, and designate active staff as organization administrators. Role permissions remain separate from organization membership: assign both deliberately and apply least privilege.

Employment status controls login eligibility. `ACTIVE` permits access; `ON_LEAVE` or `SUSPENDED` suspends the account; `TERMINATED` disables it. Only active employees of an organization can be designated as its administrator. All changes create audit evidence.
## API clients

Open `/admin/api-clients`:

1. Select the fictional agency.
2. Name the client.
3. Set a reasonable per-minute limit.
4. Grant only required scopes.
5. Issue a short-lived token.
6. Copy the token immediately; plaintext is not retained.
7. Revoke it when no longer required.

## Operational review

Use `/reports`, `/corrections`, and `/notifications`. Audit records are append-oriented and have no normal edit/delete interface.

## Production checklist

- Replace local accounts and passwords.
- Use HTTPS and secure cookies.
- Use independent random keys.
- Use a least-privilege database account.
- Keep `config`, `storage`, backups, tests, and documentation outside public web access.
- Protect and monitor logs.
- Establish encrypted backup, restoration, credential rotation, retention, and incident-response procedures.
