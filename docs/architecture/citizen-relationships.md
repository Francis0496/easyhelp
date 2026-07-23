# Citizen and Relationship Architecture

## Citizen profiles

Citizen profiles centralize identity information and link to birth records, death records, and typed relationships. District scope is applied to both search results and direct profile access.

## Duplicate detection

Before creation, EasyHelp checks:

- exact case-insensitive first name, last name, and date of birth;
- phonetic `SOUNDEX` name similarity, constrained by date of birth when supplied.

Exact candidates are rejected by the service. Any likely candidate shown by the form blocks normal creation for human review. Profiles are never merged automatically.

## Relationship convention

`citizen_id` is the subject and `related_citizen_id` is the referenced person. For example, a child profile pointing to a parent uses:

```text
citizen_id = child
related_citizen_id = parent
relationship_type = PARENT
```

Self-links, duplicate typed links, and invalid date ranges are rejected. Birth registration acceptance automatically creates child-to-parent relationships.

## Controlled corrections

Approved linked birth or death records are not directly edited from a citizen profile. Authorized users submit a `registration_corrections` request with:

- linked record;
- reason;
- requested change summary;
- requester and timestamp.

Review and application of those corrections remains Phase 12 work.

