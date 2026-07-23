# Certificate Management Architecture

## Lifecycle

```text
APPROVED REGISTRATION -> ACTIVE CERTIFICATE
ACTIVE -> REVOKED
ACTIVE or REVOKED -> SUPERSEDED -> NEW ACTIVE CERTIFICATE
```

Reissues retain `parent_certificate_id`, preserving certificate lineage. Civil registrations are updated to `CERTIFICATE_ISSUED`.

## Verification tokens

The token is an HMAC of the certificate number using a secret key:

- no citizen data is encoded;
- only SHA-256 of the token is stored;
- authorized print views can reconstruct the token;
- public verification hashes the submitted token for lookup.

The development key must be overridden outside local development. Changing the key invalidates reconstruction for existing certificates and therefore requires controlled key management in production.

## Public disclosure

Public verification returns only:

- validity/current status;
- certificate type;
- first name and last-name initial;
- registration date;
- prototype issuing system.

It does not return full civil-event, parent, cause-of-death, address, or internal identifier data.

## Certificate requests

Request tracking uses a random 256-bit opaque token. Only its hash is stored, so the requester must save the displayed token when submitting.

## Printing

Print CSS removes application navigation and formats the certificate. Every output prominently states that it is a dissertation prototype and not an official government certificate.

