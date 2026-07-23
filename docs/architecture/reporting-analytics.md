# Reporting and analytics

Phase 11 reports are generated from existing indexed operational tables through prepared aggregate queries. The browser receives category labels and counts only—never citizen-level rows.

Controls include permission checks, server-side date/status validation, district-scope intersection, a small-cell display threshold of three, CSV formula-prefix neutralization, a fixed export allowlist, and `no-store` CSV responses. Dashboard summaries follow the same authorized district scope.

Available aggregations cover births and deaths by district, sex, month, facility/cause, and workflow status; certificates by type; verification outcomes; and late birth registrations using a 42-day rule.
