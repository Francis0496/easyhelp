# Phase 2 Database Test Record

Date: 23 July 2026  
Engine tested: MariaDB 10.4.32

## Outcome

The Phase 2 schema and fictional lookup seed installed successfully on the local XAMPP MariaDB engine. Repeat import also succeeded.

## Results

| Check | Result |
|---|---|
| Clean `easyhelp_db` creation | Passed |
| Schema import | Passed |
| Seed import | Passed |
| Repeat schema and seed import | Passed |
| Base table count | Passed: 38 |
| InnoDB engine on every table | Passed |
| `utf8mb4_unicode_ci` on every table | Passed |
| Foreign-key coverage | Passed: 102 constraints |
| District seed count | Passed: 5 |
| System role count | Passed: 7 |
| Permission count | Passed: 37 |
| API scope count | Passed: 6 |
| Role-permission mappings | Passed: all seven roles mapped |
| Sensitive/demo operational tables empty | Passed |
| Duplicate unique-key rejection | Passed |
| Invalid foreign-key rejection | Passed |
| PHP PDO connectivity | Passed |

Automated integration result: 16 passed, 0 failed.

## Defects found and fixed

1. The integration test and documentation retained a preliminary expectation of 36 tables after the final schema reached 38. The expected count was corrected to match the verified live schema.
2. Two redundant global-namespace PHP imports produced warnings in the integration test. They were removed and syntax was rechecked.
3. The initial lookup seed defined roles and permissions but not their default grants. Conservative role-permission mappings were added and verified.

## Data safety

- No users or password hashes were seeded.
- No citizens, births, deaths, certificates, API clients, or API tokens were seeded.
- Organizations and contacts use explicit demonstration names and reserved `example.test` addresses.
- Integrity tests write only inside transactions and roll back.

## Known environment warning

PHP CLI continues to report the pre-existing duplicate OpenSSL module declaration in XAMPP's global `php.ini`. It is unrelated to the database schema.