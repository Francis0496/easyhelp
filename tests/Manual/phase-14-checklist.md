# Phase 14 end-to-end manual checklist

1. Facility officer creates and submits fictional birth and death notifications.
2. District registrar accepts both and confirms linked citizen profiles.
3. National registrar approves both and issues certificates.
4. Public user verifies each certificate using its secure token.
5. Agency officer verifies the certificate and sees only restricted data.
6. Super administrator provisions a narrowly scoped API client and tests allowed/forbidden endpoints.
7. Statistics officer confirms aggregate reports update without personal rows.
8. National registrar submits a correction; confirm an active certificate blocks application.
9. Revoke the certificate, approve the correction, and confirm the source version increments.
10. Confirm requester/reviewer notifications and audit evidence.
11. Repeat role-forbidden URLs and confirm HTTP 403.
12. Check reports, corrections, citizen search, and public request pages at desktop and mobile widths.
13. Remove only the fictional demonstration records created for this run.
