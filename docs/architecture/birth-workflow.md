# Birth Notification and Registration Workflow

## State model

```text
Notification: DRAFT -> SUBMITTED -> ACCEPTED
Registration: UNDER_REVIEW -> APPROVED | REJECTED | CORRECTION_REQUESTED
```

Acceptance is transactional: it creates the child citizen profile and birth registration, changes the notification state, writes approval history, and writes an audit event.

## Access model

- `births.create`: create a draft within assigned facility/district scope
- `births.submit`: submit a draft
- `births.view`: search and view scoped records
- `births.review`: district acceptance and registration creation
- `births.approve`: national approval, rejection, or correction request

Direct detail URLs repeat the district/facility checks; list filtering is not treated as authorization.

## Data behavior

- Informant information is stored as an event snapshot.
- Parent names supplied in Phase 5 create explicit citizen profiles and links.
- Advanced candidate matching and duplicate merging are deferred to Phase 7.
- Child citizen creation occurs only after district acceptance.
- Registration and notification numbers use a date prefix plus cryptographically random bytes.
- Approved records require the approving user and timestamp through database constraints.

## Privacy

All development and test records must be fictional. The module does not expose birth data publicly or through an API.

