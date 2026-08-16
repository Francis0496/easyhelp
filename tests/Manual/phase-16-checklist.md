# Phase 16 manual release checklist

- [ ] Install transformed schema and seed into a uniquely named empty validation database.
- [ ] Confirm 42 tables, 115 foreign keys, seven roles, 37 permissions, and six API scopes.
- [ ] Confirm no operational civil records, certificates, API clients, or API tokens are seeded.
- [ ] Remove only the isolated validation database.
- [ ] Run PHP syntax validation across application, routes, configuration, and tests.
- [ ] Run documentation and release-readiness checks.
- [ ] Run the complete automated regression.
- [ ] Confirm `/health` returns 200 and unauthenticated `/dashboard` redirects to sign-in.
- [ ] Confirm runtime files and local configuration are absent from the release manifest.
- [ ] Preserve local user-created data and configuration.
