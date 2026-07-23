# Viva demonstration script

Use fictional data only. Before presenting, start Apache and MariaDB, refresh the fictional development users, and confirm `/health`.

## Ten-minute demonstration

1. **Boundary and architecture (1 minute).** State that EasyHelp is an academic prototype. Show the health page and briefly explain the modular PHP application, MariaDB schema, role permissions, operational scopes, and audit trail.
2. **Birth registration (2 minutes).** Sign in as a facility officer, create a fictional birth draft, and submit it. As district registrar, accept/register it. As national registrar, approve it. Show the resulting citizen and parent relationships.
3. **Certificate lifecycle (1 minute).** Issue the approved birth certificate, open its print view, and explain that only the HMAC hash of its opaque verification token is stored.
4. **Public verification (1 minute).** Sign out and verify the certificate. Point out the deliberately limited response and throttling. Submit a fictional certificate request and track it with the one-time status token.
5. **Agency and API separation (1 minute).** Show the agency officer’s purpose-bound verification history. Explain that REST clients use separately scoped, expiring bearer tokens stored only as hashes.
6. **Governance workflow (1 minute).** Submit an allowlisted correction, approve it as an authorized reviewer, and show the version change, notification, and before/after audit evidence.
7. **Reports and privacy (1 minute).** Show a scoped aggregate report, small-cell suppression, and formula-safe CSV behavior.
8. **Security and evidence (2 minutes).** Demonstrate a forbidden page for the public role, then show the role matrix, automated test report, requirements traceability, known limitations, and release checklist.

## Questions to prepare for

- Why framework-free PHP? To make core web, security, database, and architectural decisions visible within the dissertation scope.
- Why hash tokens? A database disclosure should not immediately reveal usable certificate, tracking, or API credentials.
- Why both roles and scopes? Roles express duties; district, facility, and agency assignments constrain the records within those duties.
- Why suppress small report cells? Aggregate output can still disclose individuals in sparse categories.
- What is not production-ready? External integrations, MFA/reset, independent security assessment, scale testing, operational monitoring, and formal governance.

End by opening [functional traceability](../dissertation/functional-requirements-traceability.md) and mapping the demonstrated behavior to its automated evidence.
