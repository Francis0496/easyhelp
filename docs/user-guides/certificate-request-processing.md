# Processing a public certificate request

## Applicant

Open **Request certificate**, select Birth or Death, provide the subject's name and your details, relationship and purpose. Add the registration number if known. Save the private tracking token. Use **Track request** to follow progress; the token is not a certificate or proof of entitlement.

No payment, email/SMS notification, automatic approval or online certificate download is provided by this workflow.

## Registrar

You need `requests.manage` (currently granted to national registrars and super administrators). Approval also requires the appropriate birth/death approval permission.

1. Open **Certificate requests** from the sidebar. Filter by status and open a request.
2. Select **Start review**, write an internal note and confirm the action.
3. Verify identity and entitlement using the institution's process. Match the person to an approved civil registration. Do not treat the name or reference supplied online as proof.
4. Select **Approve request**, enter the verified registration number, record a note, and tick the verification confirmation. Alternatively, reject with an internal reason.
5. Open **Certificates** and issue the verified registration's certificate if it has none. If an active certificate exists, the request uses that certificate rather than issuing another.
6. Return and choose **Mark ready for collection**. The system links the active certificate.
7. At handover, verify the collector and choose **Confirm collection**, with the confirmation checkbox and note.

Notes are internal. The applicant sees standard status guidance, not internal reasons, identities, contact details or registration identifiers.

## Exceptions

- **No eligible registration:** do not approve until the registration has been approved through the normal registration workflow.
- **Wrong certificate type:** reject/cancel and ask the applicant to submit the correct type; requests cannot be silently changed to another type.
- **Revoked/replaced certificate after readiness:** collection is blocked. Cancel the request and review a new application for a replacement. Public tracking shows a collection hold.
- **Stale form / duplicate click:** reload the request; another decision may already have been saved.
- **Legacy request without subject:** confirm the subject during review before approving against the verified registration number.
- **Rejected, cancelled or collected:** the request is closed and its history retained. It cannot be reopened through the normal interface.

For repeatable automated testing without modifying working records, follow the [Phase 19A test report](../testing/phase-19a-certificate-requests.md).
