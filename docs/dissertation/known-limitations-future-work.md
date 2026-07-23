# Known limitations and future work

## Prototype limitations

- Local XAMPP deployment; no official government infrastructure.
- Fictional demonstration data only.
- No live connection to health, identity, immigration, social-protection, or statistics systems.
- No external email or SMS; notifications are in-system.
- No completed password-reset UI or two-step verification.
- Supporting-document metadata exists, but no upload endpoint is exposed.
- Certificate verification uses a secure URL/token rather than a generated QR graphic.
- No production PKI/digital signature or hardware security module.
- No independent legal, privacy, accessibility, penetration, or operational audit.
- No production-scale load, failover, disaster-recovery, or backup-restoration exercise.
- Audit rows are protected by application permissions but are not stored in external immutable storage.

## Future improvements

- Formal data-protection impact assessment and Sierra Leone legal/policy review.
- Accessible user research with registrars, facilities, agencies, and citizens.
- Password reset, phishing-resistant MFA, and privileged-action reauthentication.
- Protected document upload with MIME validation, malware scanning, quarantine, retention, and access logging.
- Signed PDF/QR certificate rendering with managed signing keys.
- OpenAPI specification and agency sandbox/developer portal.
- Distributed rate limiting and centralized security monitoring.
- Encrypted automated backup/restore and business-continuity drills.
- Queued notifications and approved email/SMS integrations.
- Production observability, performance testing, and horizontal deployment.
