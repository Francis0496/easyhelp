# Security hardening

Phase 13 reviewed authentication, authorization, sessions, CSRF, output handling, SQL construction, public verification, corrections, reports, and the REST API.

Confirmed improvements include debug-off defaults, environment-driven database/security configuration, a production configuration guard, periodic session-ID rotation, logout-cookie deletion, constant-work password verification for unknown accounts, public verification rate limiting using HMAC-hashed requester metadata, stricter full-certificate authorization, certificate-request submission throttling, cross-origin isolation headers, conditional HSTS, and no-store application responses.

The guard refuses production startup when HTTPS, secure cookies, independent security keys, debug settings, or database least privilege are unsafe.

No document-upload feature is currently exposed, so upload MIME/path controls remain a deployment requirement rather than an implemented endpoint.
