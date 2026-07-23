# Administration Module

The administration module is available under `/easyhelp/admin` and is protected by granular permissions.

## Capabilities

- Dashboard counts for users, institutions, districts, facilities, roles, and audit events
- Searchable, paginated user list
- User creation with runtime password hashing and one initial role
- Account suspension and activation with self-suspension prevention
- Role-to-permission assignment
- Institution, district, chiefdom, and health-facility creation
- Audit events for every successful administrative mutation

## Authorization mapping

- Dashboard and user list: `users.view`
- Create user: `users.create`
- Suspend/reactivate: `users.suspend`
- View/update roles: `roles.manage` and `permissions.manage`
- Reference data: `institutions.manage`

Location-specific permission separation can be refined during the full Phase 13 authorization review. Service-layer validation and database constraints remain authoritative.

## Safety

- All mutations require CSRF tokens.
- User creation and facility creation use transactions where multiple tables change.
- Duplicate usernames, emails, codes, and names are rejected by database constraints.
- Passwords are never stored or audited as plaintext.
- Approved civil records are outside the administration module.

