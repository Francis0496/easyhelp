# Phase 1 Manual Test Checklist

## Prerequisites

1. Copy `config/local.example.php` to `config/local.php` only when local values differ.
2. Start Apache in XAMPP.
3. Start MariaDB if database connectivity is to be checked. The database will remain unavailable until Phase 2 creates `easyhelp_db`.

## Browser checks

- Open `http://localhost/easyhelp/`.
- Confirm the System health page renders without PHP warnings or stack traces.
- Confirm the layout adapts at narrow browser widths.
- Confirm the page states clearly that this is a demonstration prototype.
- Confirm `/easyhelp/health` renders the same health page.
- Confirm `/easyhelp/api/health` returns JSON.
- Confirm an unknown path returns the branded 404 page and HTTP 404.
- Confirm direct directory browsing is denied.
- Inspect response headers for CSP, frame denial, MIME sniffing prevention, referrer policy, and permissions policy.

## Expected pre-Phase 2 result

- PHP foundation: Operational
- Required extensions: Loaded
- Database: Not ready
- API health status: HTTP 503 with `status` equal to `degraded`

