# Phase 11 manual browser checklist

1. Sign in as `national.registrar` or `statistics.officer` and open `/reports`.
2. Confirm aggregate cards and empty-state messages render without personal data.
3. Apply from/to dates, district, and status filters.
4. Confirm a district-scoped account cannot request another district.
5. Confirm category cells containing one or two records display as `<3`.
6. Export each CSV dataset and confirm only category/count columns are present.
7. Use Print report and confirm controls/navigation are hidden.
8. Sign in as `public.user`; confirm `/reports` and `/reports/export` return HTTP 403.
