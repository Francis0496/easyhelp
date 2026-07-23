# Viva demonstration and evidence guide

## Recommended 12-minute sequence

1. State that EasyHelp is a fictional academic prototype.
2. Show the health page and three-tier architecture.
3. Sign in as facility officer; create and submit a birth notification.
4. Sign in as district registrar; accept it and show the linked citizen.
5. Sign in as national registrar; approve and issue the certificate.
6. Use public verification and explain data minimization.
7. Use the agency portal and explain purpose, scope, history, and audit.
8. Show one scoped API request and request ID.
9. Show aggregate reports and small-cell suppression.
10. Demonstrate that an active certificate blocks correction; revoke, approve correction, and show version/audit evidence.
11. Show the 134/134 test result and traceability matrix.
12. Close with limitations and future work.

## Questions to prepare for

- Why framework-free PHP? To demonstrate core architecture and security mechanisms within the approved XAMPP constraints.
- Why not expose complete records? Least privilege and purpose limitation.
- Why hash API tokens and requester metadata? Credential protection and privacy-reduced abuse correlation.
- Why block corrections with active certificates? To prevent the certificate and source registration from silently diverging.
- Is it production ready? No. The prototype demonstrates requirements; production needs legal, infrastructure, privacy, accessibility, penetration, operational, and scale assurance.
