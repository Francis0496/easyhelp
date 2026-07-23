# EasyHelp Database Architecture

## Platform

- Database: MariaDB 10.4.32 (MySQL-compatible)
- Database name: `easyhelp_db`
- Storage engine: InnoDB
- Character set: `utf8mb4`
- Collation: `utf8mb4_unicode_ci`
- Canonical schema: `database/schema.sql`
- Fictional lookup seed: `database/seed.sql`

## Design principles

- Explicit foreign keys are preferred to unvalidated generic entity identifiers.
- Approved civil records are preserved and corrected through history rather than normally deleted.
- Roles grant permissions, while district, facility, and agency assignment tables constrain data scope.
- Passwords, reset tokens, API tokens, request tracking tokens, and certificate verification tokens are represented only by hash columns.
- IP addresses and user agents are designed to be hashed where logging does not require their raw value.
- Civil-event dates are stored as `DATE`/`TIME`; application/audit timestamps use `DATETIME` and the application timezone policy.
- All demonstration seed data uses `example.test` addresses and names explicitly identifying it as sample data.

## Installation

See [installation.md](installation.md).

## Model references

- [Entity relationship diagram](erd.md)
- [Data dictionary](data-dictionary.md)
- [Business rules](business-rules.md)

