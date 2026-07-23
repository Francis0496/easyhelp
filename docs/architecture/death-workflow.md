# Death Notification and Registration Workflow

## State model

```text
Notification: DRAFT -> SUBMITTED -> ACCEPTED
Registration: UNDER_REVIEW -> APPROVED | REJECTED | CORRECTION_REQUESTED
```

District acceptance transactionally creates a provisional deceased-person citizen profile and a death registration. National approval atomically marks both the registration as approved and the citizen as deceased with the recorded death date/time.

## Access model

- `deaths.create`: scoped notification creation
- `deaths.submit`: draft submission
- `deaths.view`: scoped list/detail access
- `deaths.review`: district acceptance
- `deaths.approve`: national decision

Cause-of-death information is displayed only within the protected module. Both list queries and direct detail URLs enforce assignments.

## Data rules

- Death cannot be in the future.
- A known birth date cannot be later than death.
- Medically certified notifications require a cause category.
- Informant information is retained as an event snapshot.
- Registration, citizen, history, status, and audit changes are transactional.
- Advanced deceased-person matching is deferred to Phase 7.

