# EasyHelp v1.0.0 release manifest

Prepared: 23 July 2026

## Include

The release source consists of `.htaccess`, `bootstrap.php`, `README.md`, `CHANGELOG.md`, and the `api`, `app`, `config`, `database`, `docs`, `public`, `routes`, `tests`, and `views` trees, subject to the exclusions below.

## Exclude

- `.git/`, `.agents/`, `AGENTS.md`, and `temporary.txt`
- `.env`, `.env.*` other than an example, and `config/local.php`
- Contents of `storage/logs`, `storage/sessions`, `storage/temporary`, and `storage/certificates`, except `.gitkeep`
- Contents of `public/uploads` and `database/backups`, except `.gitkeep`
- Generated certificates, uploaded evidence, database exports, logs, session files, caches, and one-time credentials

These exclusions preserve developer instructions and machine/user-specific runtime state outside the distributable package.

## Critical-file SHA-256

| File | SHA-256 |
|---|---|
| `bootstrap.php` | `567d1ba96e8490534565e1474983ed80428870096b722fa264f933142bb96f9c` |
| `public/index.php` | `ec810bac4e0f5efb8a06517a93afbcb60e5eb4b41573caec882fd698cbe22f8a` |
| `routes/web.php` | `e2fe60f8129acb66582ffd11b6393c808dd2071f2605689a44bfb2339acd8a6a` |
| `routes/api.php` | `e2fe60f8129acb66582ffd11b6393c808dd2071f2605689a44bfb2339acd8a6a` |
| `database/schema.sql` | `72dc84821dc18fb062374782bd141ba601463b6796037f6f13b3169c2a33eec1` |
| `database/seed.sql` | `97a7801de364eed0d955dcdf88c747d0554879a4a7f3c180cd67e5378db50b7e` |

Recompute hashes after modifying any listed file. This manifest documents source integrity; it is not a cryptographic signature or a substitute for a trusted distribution channel.
