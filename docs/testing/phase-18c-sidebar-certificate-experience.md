# Phase 18C sidebar and certificate experience evidence

EasyHelp remains an academic prototype using fictional demonstration data and is not an official government service.

## Browser verification

- Super Administrator dashboard rendered with grouped desktop sidebar.
- Certificate management rendered with a clear no-eligibility explanation.
- Certificate select and issue button were disabled when no registration qualified.
- Most-specific active navigation selected Certificates and Dashboard correctly.
- At 390 × 844, the sidebar was off-canvas until opened.
- The mobile toggle updated `aria-expanded`; the overlay appeared and no page-level overflow occurred.
- Signed-in identity and secure sign-out remained reachable.
- No browser console errors or warnings were observed.

## Automated coverage

Twelve focused checks cover workspace mode, semantic sidebar, information groups, permission awareness, retained public navigation, drawer interaction, responsive and print behavior, dashboard capability translation, technical access disclosure, certificate eligibility explanation, disabled impossible submission, and table empty states.

The existing seven-role matrix continues to verify least-privilege permissions independently of navigation presentation.