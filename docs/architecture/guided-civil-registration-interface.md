# Guided civil-registration interface

## Purpose

Phase 18E redesigns birth, death, and citizen interfaces while preserving their existing controllers, validators, permission checks, field names, workflow transitions, and audit behavior. EasyHelp remains an academic prototype using fictional demonstration data and is not an official government service.

## Interaction model

Creation pages use four concepts:

1. a clear workflow purpose and privacy notice;
2. a compact progress indicator;
3. grouped semantic fieldsets with required-field guidance;
4. a review-oriented submission bar that explains the resulting state.

Birth and death submission continues to create a draft. It does not bypass district review or national approval.

## List and search pages

Birth, death, and citizen directories now include workflow summaries, labelled filters, status badges, meaningful empty states, responsive tables, and permission-aware primary actions.

## Record pages

Birth and death detail pages show notification progress, structured event information, restricted data distinctions, the next permitted action, and a separate national decision panel. Server-side permission middleware remains authoritative.

Citizen profiles now separate identity, duplicate review, life-event evidence, relationships, and linked records. Relationship creation retains all original identifiers and date fields.

## Responsive behavior

Desktop forms use balanced multi-column sections. At 700 pixels and below, fields, progress, decisions, relationships, and linked records become single-column. Sticky submission controls become normal-flow controls on mobile to avoid obscuring fields.