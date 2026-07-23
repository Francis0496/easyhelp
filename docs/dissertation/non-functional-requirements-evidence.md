# Non-functional requirements evidence

| ID | Quality requirement | Evidence | Limitation |
| --- | --- | --- | --- |
| NFR-01 | Security | Native PDO prepares, CSRF, output escaping, CSP, sessions, lockout, rate limits, production guard | Independent penetration test not performed |
| NFR-02 | Privacy | Minimal public/agency/API output, aggregate reporting, small-cell suppression, HMAC metadata | Legal/privacy impact assessment required for real deployment |
| NFR-03 | Reliability | Transactions for multi-table workflows, FKs, constraints, versioned corrections | No clustered failover |
| NFR-04 | Integrity | Approval history, audit logs, certificate lifecycle, correction before/after data | Audit logs are not externally immutable/WORM |
| NFR-05 | Maintainability | MVC-inspired separation, services, validators, central configuration | Framework-free design requires project-specific onboarding |
| NFR-06 | Usability | Consistent forms, errors, responsive layouts, empty states, print view | Formal user study not completed |
| NFR-07 | Accessibility | Semantic labels, keyboard-operable native controls, responsive text/layout | Automated WCAG audit and assistive-technology study outstanding |
| NFR-08 | Performance | Indexed schema, bounded lists, aggregate queries, API rate limits | No production-scale load test |
| NFR-09 | Portability | Tested XAMPP/PHP/MariaDB setup and installation guide | Not tested on Linux hosting |
| NFR-10 | Testability | 134 automated checks, browser/manual checklists, deterministic cleanup | No continuous-integration server configured |
| NFR-11 | Recoverability | SQL schema/seed and backup guidance | Automated encrypted backup/restore workflow not implemented |
| NFR-12 | Interoperability | Versioned JSON API, bearer identity, scopes, statuses, request IDs | No real agency integration |
