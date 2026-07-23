# Entity Relationship Diagram

The diagram is divided into bounded areas for readability. It shows principal relationships rather than every descriptive column.

```mermaid
erDiagram
    DISTRICTS ||--o{ CHIEFDOMS : contains
    CHIEFDOMS ||--o{ TOWNS : contains
    DISTRICTS ||--o{ INSTITUTIONS : locates
    INSTITUTIONS ||--o| HEALTH_FACILITIES : specializes
    INSTITUTIONS ||--o| GOVERNMENT_AGENCIES : specializes

    INSTITUTIONS ||--o{ USERS : employs
    USERS ||--o{ USER_ROLES : receives
    ROLES ||--o{ USER_ROLES : assigned
    ROLES ||--o{ ROLE_PERMISSIONS : grants
    PERMISSIONS ||--o{ ROLE_PERMISSIONS : included
    USERS ||--o{ USER_DISTRICTS : scoped
    DISTRICTS ||--o{ USER_DISTRICTS : permits
    USERS ||--o{ USER_HEALTH_FACILITIES : scoped
    HEALTH_FACILITIES ||--o{ USER_HEALTH_FACILITIES : permits
    USERS ||--o{ USER_GOVERNMENT_AGENCIES : scoped
    GOVERNMENT_AGENCIES ||--o{ USER_GOVERNMENT_AGENCIES : permits
```

```mermaid
erDiagram
    CITIZENS ||--o{ CITIZEN_RELATIONSHIPS : subject
    CITIZENS ||--o{ CITIZEN_RELATIONSHIPS : related
    CITIZENS ||--o{ INFORMANTS : may_identify

    HEALTH_FACILITIES ||--o{ BIRTH_NOTIFICATIONS : submits
    INFORMANTS ||--o{ BIRTH_NOTIFICATIONS : informs
    BIRTH_NOTIFICATIONS ||--o| BIRTH_RECORDS : becomes
    CITIZENS ||--o| BIRTH_RECORDS : child

    HEALTH_FACILITIES ||--o{ DEATH_NOTIFICATIONS : submits
    INFORMANTS ||--o{ DEATH_NOTIFICATIONS : informs
    DEATH_NOTIFICATIONS ||--o| DEATH_RECORDS : becomes
    CITIZENS ||--o| DEATH_RECORDS : deceased
    DEATH_CAUSES ||--o{ DEATH_RECORDS : classifies

    BIRTH_RECORDS ||--o{ SUPPORTING_DOCUMENTS : supports
    DEATH_RECORDS ||--o{ SUPPORTING_DOCUMENTS : supports
    BIRTH_RECORDS ||--o{ APPROVAL_HISTORY : records
    DEATH_RECORDS ||--o{ APPROVAL_HISTORY : records
    BIRTH_RECORDS ||--o{ REGISTRATION_CORRECTIONS : corrects
    DEATH_RECORDS ||--o{ REGISTRATION_CORRECTIONS : corrects
```

```mermaid
erDiagram
    BIRTH_RECORDS ||--o{ CERTIFICATES : certifies
    DEATH_RECORDS ||--o{ CERTIFICATES : certifies
    CERTIFICATES ||--o{ CERTIFICATES : reissues
    CERTIFICATES ||--o{ CERTIFICATE_VERIFICATIONS : verified
    BIRTH_RECORDS ||--o{ CERTIFICATE_REQUESTS : requested
    DEATH_RECORDS ||--o{ CERTIFICATE_REQUESTS : requested

    GOVERNMENT_AGENCIES ||--o{ API_CLIENTS : owns
    API_CLIENTS ||--o{ API_CLIENT_SCOPES : receives
    API_SCOPES ||--o{ API_CLIENT_SCOPES : grants
    API_CLIENTS ||--o{ API_TOKENS : authenticates
    API_CLIENTS ||--o{ API_ACCESS_LOGS : requests
    API_TOKENS ||--o{ API_ACCESS_LOGS : used_by
    GOVERNMENT_AGENCIES ||--o{ CERTIFICATE_VERIFICATIONS : requests

    USERS ||--o{ LOGIN_ATTEMPTS : attempts
    USERS ||--o{ PASSWORD_RESET_TOKENS : resets
    USERS ||--o{ NOTIFICATIONS : receives
    USERS ||--o{ AUDIT_LOGS : acts
```

## Cardinality notes

- Nullable foreign keys represent legitimate unknown, public, or pre-link states—not missing constraints.
- Multi-owner tables use check constraints to require exactly one record reference.
- `audit_logs.entity_identifier` remains textual because audit evidence must survive domain evolution and may describe failed actions where no entity was created.

