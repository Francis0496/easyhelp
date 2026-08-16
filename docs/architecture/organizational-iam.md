# Organizational identity and access management

## Prototype scope

EasyHelp implements functional multi-user organizational identity for fictional government staff. It does not connect to a production government directory, national single sign-on, or real employee records.

## Identity model

Each user retains a unique username, email address, password hash, roles, permissions, and operational assignments. An optional employment profile links a staff user to one active organization, department, position, employee number, supervisor, employment dates, and employment status. System or public demonstration accounts may remain without employment profiles.

Organizations are represented by the existing `institutions` entity. `organization_departments` supports organization-specific and nested departments. `organization_positions` defines organization-wide or department-specific job positions. `organization_administrators` records designated administrators but does not itself grant permissions; the user must still receive an authorized role and explicit permissions.

## Enforcement

Authentication succeeds only when the account is active and, when an employment profile exists, the employment and organization are active and the current date falls within the employment dates. Suspending or terminating employment synchronizes the account to suspended or disabled status. Department and position selections are validated against their organization to prevent cross-organization assignment.

Roles and permissions remain separate from organization membership. Existing district, facility, and agency assignments continue to constrain operational data. The permission service additionally exposes the active organization identifier in the authenticated scope.

## Administration

Users with `institutions.manage` can open `/admin/iam` to create departments and positions, assign or update employment profiles, and designate actively employed organization administrators. Mutations require CSRF protection, server-side validation, database constraints, and audit events.

## Audit events

- `IAM_DEPARTMENT_CREATED`
- `IAM_POSITION_CREATED`
- `IAM_EMPLOYMENT_UPDATED`
- `IAM_ORGANIZATION_ADMIN_ASSIGNED`

No passwords, authentication tokens, or sensitive employee secrets are included in IAM audit summaries.

## Future IAM phases

Delegated account-request approval, MFA, active-session management, and periodic access-review campaigns remain later phases. Organization-administrator designation deliberately does not provide those capabilities before their workflows and separation-of-duty controls are implemented.
