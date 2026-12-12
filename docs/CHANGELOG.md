# Changelog

## Phase 06B.2 · 2026-12-12

- Connected transactional Resend templates to Fortify, payment reviews and booking events. Prepared activation and reminder entry points for future scheduling.
- Added a PostgreSQL email delivery ledger, dedicated database queues, controlled retries and signed Resend delivery updates.
- Documented the planned React Native member app and the requirements for secure password recovery.

## Phase 06B.1 · 2026-12-12

- Connected contact verification and post-verification member welcome emails to published Resend templates.
- Added single-recipient synthetic email commands, read-only template checks and mocked SDK coverage.

## Phase 06 · 2026-12-12

- Added coach management, private photos, a training service catalog and a weekly session calendar.
- Added prepaid training package purchasing through manual payment confirmation, session reservations, attendance outcomes and a deduction ledger.
- Prepared after-commit training events for email delivery and reminders in Phase 06B.

## Phase 05B · 2026-12-12

- Moved Laravel to Supabase PostgreSQL using the Session pooler, a private application schema and a restricted runtime login.
- Preserved legacy records and identity sequences and retained an encrypted source backup.
- Updated the purchase status constraint and integer ranges for PostgreSQL. Ran the full suite and payment and entry race tests on disposable PostgreSQL databases.

## Phase 05 · 2026-12-12

- Added member QR cards with encrypted display tokens, staff and owner revocation, and replacement.
- Added local camera scanning, keyboard scanner input, member-number lookup and server-side entry decisions. Visits require approved access rules and a confirmed entitlement.
- Added staff decision history, authorized visit counts, searchable admin visit history, and private member visit history.

## Phase 04 · 2026-12-12

- Added configurable payment channels, private evidence, transaction search, cash recording and auditable manual review.
- Added policy-gated, transactional membership and day-pass fulfillment, idempotent confirmation and printable internal receipts.
- Kept live confirmation disabled until the gym’s fulfillment decisions are configured.
- Verified all eleven migrations on `jfitness`, 85 Pest tests, the browser workflow and simultaneous initial and renewal confirmations in MariaDB.

## Phase 03 · 2026-12-12

- Added account-linked member records, an auditable directory and archival, and read-only membership history.
- Added plans, day passes, rate categories, eligibility review, promotions, and a mobile membership catalog.
- Stored server-calculated purchase quotes and historical snapshots. Requests remain pending payment.

## Phase 02 · 2026-12-11

- Added database-backed Gym Admin and Gym Member roles, role-specific dashboards and profiles, and console-only admin provisioning.
- Replaced signed email verification links with expiring, single-use email codes. Added resend throttling and invalidation on email changes.
- Redesigned authentication, added the admin sidebar and member bottom navigation, and built dashboard states backed by available data.
- Added explicit local demo account seeding and Pest coverage for roles, verification, session behavior and account changes.
- Applied both Phase 02 migrations. Passed 52 tests, PHP and frontend checks, and desktop and mobile viewport smoke tests in Chromium. See [acceptance tests](ACCEPTANCE-TESTS.md) for results.

## Phase 01 · 2026-12-11

- Adopted the official Laravel React starter kit at revision `528c23be248f19a316048a1f8fbe3f74d6c73807` and retained the Fortify authentication and account flows.
- Configured local XAMPP MariaDB with the `jfitness` database, UTC storage and `Asia/Manila` business time.
- Added server-side portal authorization, minimal JFitness pages and a web manifest for the member portal.
- Added Pest, portal access tests and ESLint. See [acceptance tests](ACCEPTANCE-TESTS.md) for verification and future scenarios.
- Applied all five starter migrations to `jfitness`. Verified the production build, lint and type checks, and 45 passing automated tests.
