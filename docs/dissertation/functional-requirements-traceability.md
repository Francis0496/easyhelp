# Functional requirements traceability matrix

| ID | Requirement | Implementation evidence | Test evidence | Status |
| --- | --- | --- | --- | --- |
| FR-01 | Secure login/logout and lockout | `AuthService`, auth controller and middleware | `authentication_test.php` | Implemented |
| FR-02 | Roles, permissions, and assignment scopes | Permission service, admin role management | `role_matrix_test.php` | Implemented |
| FR-03 | User and institution administration | `/admin/users`, roles, references | `admin_module_test.php` | Implemented |
| FR-04 | Birth notification and approval | Birth controller/service/views | `birth_workflow_test.php` | Implemented |
| FR-05 | Death notification and approval | Death controller/service/views | `death_workflow_test.php` | Implemented |
| FR-06 | Citizen profiles and relationships | Citizen service and registrar views | `citizen_relationship_test.php` | Implemented |
| FR-07 | Certificate issue/revoke/reissue/print | Certificate service and templates | `certificate_lifecycle_test.php` | Implemented |
| FR-08 | Public verification and request tracking | `/verify`, `/certificate-request`, `/request-status` | Certificate and security tests | Implemented |
| FR-09 | Restricted agency portal | Agency service and `/agency` | `agency_portal_test.php` | Implemented |
| FR-10 | Versioned REST verification API | `/api/v1/verify/*` | `api_interoperability_test.php` | Implemented |
| FR-11 | API clients, scopes, revocation, limits, logs | API administration/auth services | API and E2E tests | Implemented |
| FR-12 | Aggregate reports and CSV | Report service and `/reports` | `reports_test.php` | Implemented |
| FR-13 | Corrections, versions, and notifications | Correction/notification services | `correction_notification_test.php` | Implemented |
| FR-14 | Audit trail | `audit_logs` writes across services | Workflow, API, correction, and E2E tests | Implemented |
| FR-15 | Password reset | Schema supports reset tokens | No UI/service workflow | Future work |
| FR-16 | Two-step verification | Design consideration only | None | Future work |
| FR-17 | Supporting-document upload | Metadata schema exists | No upload endpoint | Future work |
| FR-18 | External email/SMS | In-system notifications only | Notification integration tests | Simulated/deferred |

The matrix deliberately labels unimplemented features and does not present schema placeholders as completed application behavior.
