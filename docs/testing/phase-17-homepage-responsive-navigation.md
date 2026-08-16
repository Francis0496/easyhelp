# Phase 17 homepage and responsive navigation

## Scope

Phase 17 replaced the obsolete foundation page at `/` with a holistic platform homepage and retained technical health reporting at `/health`. A shared, permission-aware navigation component now serves public and authenticated layouts.

## Implemented behavior

- Public routes for verification, certificate requests, and request tracking are always reachable.
- Authenticated navigation is derived from existing server-side permissions.
- The homepage explains all implemented functional modules and the event-to-verification lifecycle.
- Navigation uses an accessible native disclosure on small screens and remains usable without JavaScript.
- Layout breakpoints cover small mobile, mobile/tablet, and compact desktop widths.
- Forms retain touch-sized controls, tables remain horizontally scrollable within their container, and reduced-motion preferences are respected.
- CSS and JavaScript assets use modification-time cache versions.

## Evidence

- Homepage and navigation integration test: 10 of 10 checks passed.
- Desktop browser review confirmed all permitted navigation links, no document overflow, correct landmarks, and successful stylesheet/script loading.
- Responsive rules explicitly collapse three-column services and capabilities to two and then one column.
- The complete project regression passed 164 of 164 checks; the separate foundation runner passed seven checks.

## Prototype boundary

The homepage describes implemented academic-prototype capabilities without presenting EasyHelp as an official government service. Public links do not bypass authorization or expose protected records.
