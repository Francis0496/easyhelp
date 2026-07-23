# Phase 13 manual security checklist

1. Inspect `/easyhelp/login` response headers for CSP, frame denial, MIME sniffing denial, referrer policy, COOP, CORP, and no-store.
2. Confirm HSTS is absent on local HTTP and enabled when deployed through HTTPS.
3. Sign in as `public.user` and `agency.officer`; confirm `/certificates/{id}` returns HTTP 403.
4. Submit repeated public certificate verifications from one address; confirm throttling after 20 attempts per minute.
5. Confirm production mode refuses placeholder keys, HTTP URLs, insecure cookies, debug mode, and the root database account.
6. Confirm logout expires the session cookie.
7. Submit script markup through validated text fields and confirm it is rendered as text.
8. Confirm malformed API credentials, missing scopes, revoked tokens, and rate limits retain their documented responses.
