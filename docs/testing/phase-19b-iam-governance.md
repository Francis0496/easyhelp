# Phase 19B — Departmental IAM Requests and Access-Review Governance

Date: 16 September 2026  
Status: Complete for the bounded IAM governance and access review scope.

## Completed

- **Departmental IAM Account Requests**:
  - Organization administrators can submit account change requests: `CREATE`, `MODIFY`, `SUSPEND`, `REACTIVATE`, `TERMINATE`.
  - Non-CREATE requests require a target user belonging to the administrator's institution.
  - Organization administrators only view and manage requests within their assigned institution.
  - Requesters can cancel their own pending requests before review; cancelled/approved/rejected requests cannot be reopened.
  - Queue interface at `/admin/iam/requests` with status filtering (`PENDING`, `APPROVED`, `REJECTED`, `CANCELLED`) and pagination.
  - Request submission form at `/admin/iam/requests/create` with validation (10–1,000 char justification, employee details, role assignment, temporary credentials).
  - Detailed request view at `/admin/iam/requests/{id}` with before/after data inspection, decision rationale notes, and immutable audit history.

- **Central NCRA Review & Execution Workflow**:
  - Central administrators (`users.create` or `users.suspend`) review pending requests.
  - Rejections record the reviewer's justification notes without altering account states.
  - Approvals execute account mutations within a single unified database transaction:
    - `CREATE`: Provisions new user record, assigns system role, creates active employment profile, and updates target user link on request.
    - `MODIFY`: Updates employment details (department, position, supervisor, employee number, status, start/end dates) and syncs user account status.
    - `SUSPEND`: Suspends user account, clears locks, and records audit event.
    - `REACTIVATE`: Restores user account to ACTIVE status.
    - `TERMINATE`: Sets employment profile to TERMINATED with end date and sets user status to DISABLED.
  - Concurrency control: Pessimistic locking (`FOR UPDATE`) and `expected_status` checks prevent stale or duplicate transitions.
  - Notification dispatch: Requesters receive in-system notifications upon decision; central administrators receive notifications upon request submission.

- **Periodic Access-Review Campaigns**:
  - Central administrators (`users.view` + `institutions.manage`) can initiate access-review campaigns at `/admin/iam/reviews`.
  - Campaign creation captures a live snapshot of each active employee's current role and permissions within the selected institution.
  - Assigned reviewers record review decisions: `CONFIRMED`, `MODIFY_REQUESTED`, or `REVOKE_REQUESTED` with required justification notes (5–1,000 chars).
  - Decision locking: Once decided, reviews cannot be altered.
  - Non-assigned users cannot record decisions on another reviewer's assignments.
  - Overdue status tracking: Reviews past their due date with PENDING status are flagged as overdue.
  - Notifications: Reviewers receive notifications when assigned to campaigns; central administrators receive alerts when modification or revocation is requested.

- **Database and Installation**:
  - MariaDB 10.4.32 / PHP 8.2.12 compatible.
  - Additive, repeatable migration `database/migrations/005_iam_requests_access_reviews.sql` adds tables `iam_requests` and `access_reviews`.
  - Master `database/schema.sql` updated to include both tables (44 base tables).
  - CLI installer `database/apply-iam-governance.php` applies migrations idempotently.

- **Audit Logging**:
  - All governance events recorded in `audit_logs`:
    - `IAM_REQUEST_CREATED`
    - `IAM_REQUEST_APPROVED`
    - `IAM_REQUEST_REJECTED`
    - `IAM_REQUEST_CANCELLED`
    - `USER_CREATED` (via approved IAM request)
    - `IAM_EMPLOYMENT_UPDATED` (via approved IAM request)
    - `USER_STATUS_CHANGED` (via approved IAM request)
    - `ACCESS_REVIEW_CAMPAIGN_CREATED`
    - `ACCESS_REVIEW_DECIDED`

## Tests and Verification

- **25 focused integration tests** passed in `tests/Integration/iam_governance_test.php` in an isolated test database:
  - Migration repeatability
  - Org Admin authorization check
  - Non-org-admin rejection
  - Cross-institution submission rejection
  - Justification length boundaries
  - CREATE request submission
  - PENDING request cancellation
  - Terminal state mutation rejection
  - CREATE approval and automatic account/employment provisioning
  - SUSPEND request submission
  - Non-central approval rejection
  - SUSPEND approval and account suspension
  - REJECT decision with notes preservation
  - Stale transition protection
  - Request details and audit history verification
  - Access review campaign creation
  - Role and permissions snapshot capture
  - Unauthorized campaign creation rejection
  - Assigned reviewer CONFIRMED decision
  - Non-assigned reviewer rejection
  - Duplicate decision rejection
  - Assigned reviewer REVOKE_REQUESTED decision
  - Audit log event recording
  - In-system notification delivery
  - `canAccessGovernance` authorization logic
- **Full regression suite**: 25 of 25 test suites passed via `tests/run-isolated-regression.php`.
- **PHP syntax checks**: All PHP files checked with zero errors.

## How to Test Locally

1. **Sign in as an Organization Administrator**:
   - Access `/admin/iam/requests`.
   - Click **Submit new request**.
   - Select request type (e.g., `Create new account`), choose institution, enter staff details, role, and justification. Submit the form.
   - Verify request appears in the queue with `PENDING` status.
2. **Sign in as Super Administrator (`super.admin`)**:
   - Access `/admin/iam/requests`.
   - Open the submitted request.
   - Verify requested changes and justification.
   - Enter review notes and click **Approve and execute**.
   - Verify the request status changes to `APPROVED`, execution timestamp is recorded, and the new user appears in `/admin/users` and `/admin/iam` employment directory.
3. **Initiate an Access Review Campaign**:
   - As Super Administrator, navigate to `/admin/iam/reviews`.
   - Fill out the **Create review campaign** form with campaign name, target institution, assigned reviewer, and future due date. Submit.
   - Verify review items are generated with snapshots of roles and permissions.
4. **Record a Review Decision**:
   - Sign in as the assigned reviewer.
   - Navigate to `/admin/iam/reviews` and select an item.
   - Choose a decision (`CONFIRMED`, `MODIFY_REQUESTED`, or `REVOKE_REQUESTED`), enter justification notes, and click **Record decision**.
   - Verify decision is recorded with timestamp and locked against further edits.
