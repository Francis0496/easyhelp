# User guide

EasyHelp is a fictional academic prototype, not an official government service. Use fictional demonstration data only.

## Sign in

Open `/login`, enter the assigned username and password, and select **Sign in**. Access is based on permissions and organizational assignments, not role names alone.

## Facility officer

Use `/births/create` or `/deaths/create` to create fictional notifications. Save the draft, review it, then submit it. A submitted notification cannot be submitted twice. The officer sees only assigned facility data.

## District registrar

Use `/births` and `/deaths` to review submitted notifications in the assigned district. Acceptance creates the registration and linked citizen. Use `/citizens` to search authorized profiles and relationships.

## National registrar

Review records under `/births` and `/deaths`, then approve, reject, or request correction. Use `/certificates` to issue, print, revoke, or reissue certificates. Use `/corrections` for controlled amendments and `/notifications` for review messages.

## Statistics officer

Use `/reports` for aggregate birth, death, certificate, verification, status, and late-registration analysis. Filters include dates, district, and workflow status. Small category cells are suppressed and CSV exports contain aggregate category/count data only.

## Government agency officer

Use `/agency`, select the assigned agency, enter the certificate number, provide a lawful fictional demonstration purpose, and submit. The result is deliberately restricted and the request is audited.

## Public user

- `/verify`: verify an opaque certificate token.
- `/certificate-request`: submit a fictional request.
- `/request-status`: check status with the one-time tracking token.

Public verification never exposes a complete civil record.

## Safe use

- Use fictional records only.
- Do not share passwords, API tokens, or tracking tokens.
- Sign out after use.
- Report unexpected access or incorrect records to the demonstration administrator.
