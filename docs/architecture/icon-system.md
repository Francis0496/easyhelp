# Unified SVG icon system

## Purpose

Phase 18D replaces temporary letter markers with meaningful, dependency-free inline SVG icons. EasyHelp remains an academic prototype using fictional demonstration data and is not an official government service.

## Architecture

`EasyHelp\Helpers\Icon` owns a fixed allowlist of SVG drawing fragments. Views request icons by semantic names such as `dashboard`, `birth`, `certificate`, or `shield-check`. Unknown names fall back to an information icon, and optional CSS class names must be complete valid class tokens.

The helper always emits:

- a fixed `viewBox`;
- no script, event, URL, or user-provided SVG markup;
- `aria-hidden="true"` and `focusable="false"` because adjacent visible text provides the accessible name;
- `currentColor` strokes so themes and active states remain consistent.

## Coverage

Icons are used for sidebar destinations, public-service shortcuts, mobile menu and close controls, secure sign-out, dashboard capability cards, dashboard actions, certificate eligibility, and certificate issuance.

Visible labels remain mandatory. Icons improve recognition but never become the only source of meaning.