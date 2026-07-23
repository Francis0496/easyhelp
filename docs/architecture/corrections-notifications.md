# Corrections and notifications

Approved birth and death registrations are never directly overwritten through a general edit form. Phase 12 introduces a controlled request and decision workflow.

Requests contain one allowlisted field, a proposed value, a reason, requester, timestamps, and lifecycle status. The service checks record status, district assignment, unchanged values, and duplicate pending requests. Approval locks the request and source row, blocks records with active certificates, applies the field, increments `version_number`, and records before/after audit data. Rejection does not mutate the source record.

In-system notifications are addressed to individual users, contain safe application-relative action paths, and can be marked read only by their owner. Reviewer notifications are generated from permission grants rather than hard-coded role names.
