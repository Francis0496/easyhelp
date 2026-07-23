# Phase 8 Manual Test Checklist

1. Complete and approve a fictional birth or death registration.
2. Sign in as `national.registrar`.
3. Open `/easyhelp/certificates` and issue the certificate.
4. Confirm duplicate active issuance is rejected.
5. Open the certificate and print preview.
6. Confirm the prototype disclaimer and verification URL.
7. Open the verification URL in a signed-out browser.
8. Confirm only limited holder information appears.
9. Revoke the certificate with a reason and verify the revoked response.
10. Reissue it and confirm parent/superseded history.
11. Submit `/easyhelp/certificate-request`.
12. Save the one-time tracking token and check `/easyhelp/request-status`.
13. Confirm invalid tokens do not expose whether a person exists.
14. Confirm public users receive HTTP 403 for certificate management.

