# User Guide: IAM Governance & Access Reviews

This guide explains how departmental organization administrators and central NCRA administrators manage staff account requests and periodic access-review campaigns.

## 1. Overview

EasyHelp provides multi-tier identity and access governance:
- **Departmental Requests**: Designated organization administrators at hospitals, registries, and agencies submit account lifecycle requests rather than directly altering central credentials.
- **Central NCRA Review**: Central administrators review, verify, and approve or reject requested account operations.
- **Automated Execution**: Approved requests execute account changes atomically, creating user accounts, assigning roles, and maintaining employment profiles.
- **Access Reviews**: Periodic review campaigns ensure staff privileges remain appropriate and justified over time.

---

## 2. Departmental Account Requests

### Request Types

| Request Type | Description |
|---|---|
| **CREATE** | Provision a new staff account with an assigned system role, employee number, and department. |
| **MODIFY** | Update an existing employee's department, position, supervisor, or employment status. |
| **SUSPEND** | Temporarily suspend a staff account (e.g. pending disciplinary or administrative review). |
| **REACTIVATE** | Restore an account from suspended status back to active status. |
| **TERMINATE** | Mark employment profile as terminated and disable the user account. |

### Submitting a Request

1. Sign in as an **Organization Administrator**.
2. Open **Governance → IAM requests** in the workspace navigation.
3. Click **Submit new request**.
4. Choose the **Request type** and your **Institution**.
5. For non-CREATE requests, provide the **Target User ID**.
6. Enter the required employee details (first name, last name, username, email, phone, role, employee number, etc.).
7. Provide a clear **Justification** explaining the operational business rationale (10–1,000 characters).
8. Click **Submit request**.

### Cancelling a Request

Requesters can cancel any of their own requests while it is still in `PENDING` status:
1. Open the request from **IAM requests**.
2. Under **Cancel request**, click **Cancel request** and confirm.
3. Once cancelled, the request is closed and cannot be reopened.

---

## 3. Central Review and Decision

### Reviewing Pending Requests

1. Sign in as a **Super Administrator** or central staff with `users.create` / `users.suspend` permissions.
2. Open **Governance → IAM requests**.
3. Filter by `PENDING` to view items awaiting decision.
4. Select a request to inspect full details, requested changes, and audit trail.

### Decision Actions

- **Approve and Execute**:
  - Enter review notes verifying that candidate credentials and documentation were verified.
  - Click **Approve and execute**.
  - The system applies all account and employment changes within a secure transaction, records the execution time, updates audit logs, and notifies the requester.
- **Reject**:
  - Enter review notes explaining why the request was declined.
  - Click **Reject**.
  - No changes are applied to user accounts or employment profiles.

---

## 4. Access-Review Campaigns

### Creating a Campaign (Central Administrators)

1. Navigate to **Governance → Access reviews**.
2. Under **Create review campaign**:
   - Enter a **Campaign name** (e.g. `Q3 2026 Registry Access Audit`).
   - Select the **Target Institution**.
   - Select the **Assigned Reviewer** (e.g. the facility manager or registrar).
   - Choose a future **Due date**.
3. Click **Create campaign**.
4. The system snapshots each active staff member's role and permissions and creates review records.

### Recording Review Decisions (Assigned Reviewers)

1. Sign in as the assigned reviewer.
2. Open **Governance → Access reviews**.
3. Click **Review** on any pending assignment.
4. Review the staff member's profile and current permissions snapshot.
5. Select a decision:
   - **CONFIRMED**: Access privileges are appropriate and verified.
   - **MODIFY_REQUESTED**: Access privileges require adjustment.
   - **REVOKE_REQUESTED**: Access privileges should be revoked.
6. Provide clear justification notes (5–1,000 characters).
7. Click **Record decision**.
8. Once recorded, the decision is locked and cannot be changed.
