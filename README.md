# BitPals

[Play BitPals](https://bitpals.net/play/) · [Game wiki](https://bitpals.net/wiki/) · [How Data Diving handles files](DATA-DIVING.md)

BitPals is a pixel pet game for browsers and installed web apps. Discover companions in barcodes or files, train them offline, then reconnect for trading, the Marketplace and competitions.

**Source release 265.** This repository includes the BitPals PWA, game rules, PHP backend, site pages, database schemas, admin dashboard, merchant integration code and maintenance scripts. The [license](LICENSE) covers first-party code. Original artwork and branding are reserved. See [NOTICE.md](NOTICE.md) before redistributing assets.

## Run locally

Use PHP 8.2 or later with PDO SQLite and Sodium enabled. Node 20+ is useful for the scanner test. No package installation is required. From a fresh checkout, run the following commands in the repository root.

~~~sh
php setup.php
php public/ops/install-billing106.php
php public/ops/install-referrals115.php
php test.php
node tests/test-scan.cjs
php -S localhost:8077 -t public
~~~

Open [the local playground](http://localhost:8077/play/) or [create a local test account](http://localhost:8077/account/?mode=signup&starter=cinder). Use synthetic data. Keep the host and port as shown for the local origin check. The first three commands are one-time setup. Clear any inherited BB_CONFIG and BB_SITE_PATH overrides before starting. Keep the PHP development server on loopback. It ignores Apache access restrictions.

Setup creates a private sibling of the document root with a development database, signing keys and session storage. It refuses to overwrite an existing installation. Do not commit that directory, publish dumps, or reuse local keys on a live service. The development server does not provide production routing, jobs or payment services. Some canonical links, QR destinations, support and payment links point to the hosted game. Avoid using them with test accounts.

## Code map

- [Playground](public/play/) contains the browser UI, desktop layout, client simulation and offline persistence.
- [Scanner](public/play/dive260.js) reads local samples. [Discovery](public/play/game-systems.js) uses the resulting code. [Sync](public/play/cloud.js) submits game actions to the account API.
- [Server](public/api/) contains authoritative replay, ownership, payments, rewards and the [MySQL schema](public/api/schema.sql). Earlier rules remain for old queued saves.
- [Service worker](public/sw.js) caches offline resources. When changing assets, update both the HTML references and worker cache list.
- [Operations](public/ops/) includes CLI maintenance tools. Review their side effects and use isolated databases.
- [Wiki](public/assets/wiki-data173.js) includes historical battle comparisons. The five build recommendations come from the highest average score within each role in a level-100 simulation of 50 families, eight decks, two stances and 32 fights per loadout. Draws scored half. The specific counters came from separate repeated matchup tests.

## Scope and configuration

The public edition uses private configuration for admin_user_id, admin_username, premium_test_user_ids and nostlet_gift_sha256. These start empty. Admin access requires both the exact account ID and username. The hosted installation has deployment-specific account checks and an invitation digest in those positions. The public edition excludes account records, live configuration, credentials, the operator’s street address and phone, production deployment tooling and internal working notes. Bastion Pay is a separate service. Its BitPals merchant routes are included, its service implementation and credentials are external.

The included tests are local smoke checks. The hosted release additionally uses a private deployment gate for offline upgrades and pending saves. The SQLite fixture is for development. A hosted fork needs its own HTTPS origin, private configuration, production database, provider setup, policy pages, artwork permissions and access controls. Never expose the repository root as the document root.

## Reporting issues

Include browser, device and reproduction steps. Do not post recovery keys, files, account exports, payment details or live scan codes in issues. Report sensitive bugs privately to info@bitpals.net.

## Byte economy

The server debits 1,000,000 Bytes for lifetime Premium or 400,000 for a standard pack. Crypto-exclusive purchases remain separate. Daily discovery payouts step down after 100, 250, 500 and 1,000 unique scans per UTC day to 75%, 50%, 25% and 10%. Shop receipts and 30 rotating days of aggregate activity use the existing metadata table.
