# Final feature checklist

| Area | Release capability | Status |
|---|---|---|
| Foundation | Configuration, routing, PDO, views, errors, health endpoints | Complete |
| Database | Normalized civil-registration schema, constraints, reference seed | Complete |
| Identity | Login, logout, lockout, CSRF, sessions, role permissions and scopes | Complete |
| Administration | Users, roles, permissions, references, institutions and API clients | Complete |
| Births | Notification through national approval with audit history | Complete |
| Deaths | Notification through national approval and deceased-state update | Complete |
| Citizens | Scoped search, profiles, duplicates and family relationships | Complete |
| Certificates | Issue, print, revoke, reissue and privacy-limited public verification | Complete |
| Public requests | Certificate request and hash-only status tracking | Complete |
| Agency portal | Assigned-agency, purpose-bound certificate verification | Complete |
| REST API v1 | Six scoped endpoints, expiring hash-only tokens, limits and logs | Complete |
| Reporting | Scoped aggregates, suppression, print views and safe CSV | Complete |
| Corrections | Reviewed, allowlisted, versioned amendment workflow | Complete |
| Notifications | Owner-only workflow notifications and safe internal links | Complete |
| Security | Production guard, secure headers, rate limits and audit evidence | Complete |
| Testing | Unit-style, integration, security, role, documentation and E2E checks | Complete |
| Documentation | User, admin, agency, technical, API, evidence and release guides | Complete |

“Complete” means implemented and tested within the documented academic prototype boundary; it does not assert production accreditation.
