# Role-aware sidebar navigation

## Purpose

Phase 18C replaces the overcrowded authenticated horizontal menu with a role-aware vertical workspace. EasyHelp remains an academic prototype that uses fictional demonstration data and is not an official government service.

## Permission and scope model

Permissions continue to answer **what may this user do?** District, facility, agency, and organization assignments answer **where may they do it?** The sidebar does not grant access; it only presents destinations already authorized by server-side permission middleware.

## Information architecture

- Overview: dashboard and notifications.
- Civil registry: births, deaths, and citizens.
- Services and evidence: certificates, agency verification, reports, and corrections.
- Governance: administration, organizational IAM, and API clients.
- Public services: verification, certificate requests, and request tracking.
- Account: signed-in identity, profile, and secure sign-out.

Desktop uses a persistent 278-pixel sidebar. Tablet and mobile use an overlay drawer with an explicit toggle, close action, backdrop dismissal, Escape-key dismissal, and synchronized `aria-expanded` state.

## Dashboard presentation

Raw permission identifiers remain available in a collapsed technical disclosure for governance evidence. The primary dashboard translates them into plain-language capabilities and explains that permissions and operational assignments work together.

## Certificate eligibility repair

The certificate selector was not a JavaScript dropdown failure. It correctly had no eligible options because there were no approved registrations. The interface now:

- explains the eligibility rule;
- links to birth and death review queues;
- disables impossible submission;
- displays only non-empty birth or death option groups;
- states that records with active certificates are excluded;
- provides meaningful empty states for certificate and request tables.