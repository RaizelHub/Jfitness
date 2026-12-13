# Acceptance tests

## Phase 06D verification executed on 2026-12-13

- Phase 06C preflight passed 145 Laravel tests with 1,610 assertions on disposable PostgreSQL. The web production build, TypeScript, ESLint and Pint passed.
- Expo SDK 58 passed all 20 Expo Doctor checks, SDK dependency validation, mobile TypeScript and ESLint. The production npm audit reported zero vulnerabilities after the SDK upgrade and scoped dependency updates.
- Expo exported an Android Hermes bundle and the browser preview with the bundled brand assets and font. Expo configuration verified `com.jfitnessgym.mobile`, the official adaptive icon, development HTTP support and the standalone HTTPS policy. Both EAS profiles are configured for APK output.
- Chrome exercised the welcome and four account screens at 320, 390 and 768 px. It verified password visibility, leading zeros in the OTP field, inactive submit actions, back navigation and the guest redirect from the member dashboard. The browser run recorded zero console errors and zero account requests.
- The Android emulator displayed the native welcome and sign-in layouts using Expo Go 58.0.7. The final native check opened sign-in and verified the orange recovery link. NativeWind's interop dependency emitted an upstream ImageBackground deprecation warning. A standalone signed APK remains pending an authorized EAS project and Android signing setup.

## Phase 06C verification executed on 2026-12-13

- The full Laravel suite passed 145 tests with 1,610 assertions on disposable PostgreSQL. The ten new mobile feature tests exercise bearer scope and expiry, OTP use and expiry, recovery, account restrictions, current prices, private proofs, ownership, authenticated QR images, and booking and attendance rules. The suite also exercised existing admin payment and attendance actions.
- The payment and training concurrency harnesses confirmed single purchase and renewal receipts and terms, single prepaid activation, one reservation for the final slot, one hold for the final credit, and one deduction for repeat attendance.
- The production frontend build, TypeScript, ESLint, Vite+ checks, Pint, PHPStan and Laravel route caching passed. The Postman collection matches all 33 registered routes.
- All 12 Resend template configurations passed local dry runs. The secure reset sender and webhook signing secret are unconfigured, and live delivery remains unverified. There is no Phase 06B.3 implementation or acceptance record in the repository. The token migration was exercised only on disposable PostgreSQL.

## Phase 06B.4 verification executed on 2026-12-12

- The full isolated PostgreSQL suite passed 135 Pest tests with 1,381 assertions. New coverage checks published gym access offerings, availability, the public data fields and the HTTPS requirement for Android release links.
- Chrome inspected the landing and public authentication pages at 320, 390, 768 and 1440 px. It exercised keyboard skip navigation, the mobile menu, desktop collapse, member search and archive confirmation cancellation. At 390 px it verified the sign-in error, generic recovery confirmation and OTP form. It inspected representative admin modules and the branded receipt print view at 390 and 1440 px. The final run recorded zero browser or console errors. Browser fixtures used disposable PostgreSQL.
- Pint, PHPStan, TypeScript, ESLint, Vite+ checks and the production build passed. The Android download and revised Resend dashboard artwork are pending their respective release and approval.

## Phase 06B.2 verification executed on 2026-12-12

- All 12 locally configured template IDs passed dry-run validation. The read-only Resend metadata checks were denied by the sending-only key. Published variable definitions, inbox delivery and deployed webhook delivery remain unverified. No test email was sent in this phase.
- The isolated PostgreSQL suite passed 133 Pest tests with 1,349 assertions. The suite checked all twelve SDK payloads, payment and booking event triggers, receipt amounts, renewal coverage, one-time password reset links, rate limits, queue retries, signed webhook updates and preservation of business records after email failure.
- A Laravel database queue worker consumed an isolated job with the Resend transport mocked. API acceptance produced an `accepted` row. A signed webhook test independently recorded `delivered`.
- Supabase applied the additive email delivery migration. All 15 migrations are applied and the private application's runtime role has the intended privileges. The live email queues and ledger were empty when checked. No live worker was started. The secure reset sender and webhook signing secret remain unconfigured.
- Pint, PHPStan, TypeScript, ESLint, Vite+ checks and the production build passed.

## Phase 06B.1 verification executed on 2026-12-12

- Confirmed the effective Resend mailer, onboarding sender, sender name, API key presence, and both template ID formats. Cleared the config cache and verified the official PHP SDK at version 1.20.0.
- The read-only Resend checks returned `restricted_api_key` for both templates. Published variable definitions and the welcome template's `DASHBOARD_URL` setting still require dashboard confirmation. Live delivery was skipped because no explicit test recipient was provided.
- The isolated PostgreSQL suite passed 121 Pest tests with 1,138 assertions. The mocked SDK tests covered contract and payload validation, leading zeros, expiration, redacted errors, post-commit welcome delivery, duplicate prevention, rollback and command safeguards.
- Pint, PHPStan, TypeScript, ESLint, Vite+ checks and the production build passed.

## Phase 06 verification executed on 2026-12-12

- Confirmed the 13 prior migrations in Supabase before applying the additive training migration. The private `jfitness` schema now has all 14 migrations applied and zero pending. Laravel's restricted runtime role can access training tables, and Data API roles remain blocked.
- The complete isolated PostgreSQL suite passed 110 Pest tests with 1,051 assertions. Training tests covered coach photos and availability, schedule conflicts, checkout and confirmed activation, ownership, capacity, eligibility, cancellation, one-time attendance deductions, transaction rollback, after-commit events, and an authorized QR check-in with a real prepaid balance.
- Independent PostgreSQL workers confirmed that concurrent package confirmation produced one balance and one receipt. Competing reservations produced one booking for the final slot and one hold for the final eligible credit. Concurrent attendance confirmations returned one outcome and deducted one credit. The earlier payment and QR race checks also passed.
- Chromium verified the member training page at 320 px, including a successful reservation and an unchanged prepaid balance. At 1440 px it verified the admin calendar, roster, authorized cancellation and scheduling form.
- Pint, PHPStan, TypeScript, ESLint, Vite+ checks and the production build passed. Training policy approval and email delivery configuration remain pending.

## Phase 05B verification executed on 2026-12-12

- PostgreSQL 17.12 ran all 13 Laravel migrations in the private Supabase `jfitness` schema. A separate post-cutover Laravel process confirmed certificate and hostname verification, UTC, Read Committed, access through the restricted runtime role and HTTP 200 on the login page.
- The original MariaDB database was retained and backed up outside the repository with Windows current-user DPAPI. The encrypted backup passed a decryption and checksum check. The copy preserved and reconciled one user, one member profile and one contact-verification record, with original keys and field values. Populated PostgreSQL sequences were advanced. Sessions and cache remained in the source and encrypted backup.
- `anon`, `authenticated`, `service_role` and `authenticator` had no effective application schema, table or sequence privileges. The runtime role has application DML and sequence usage. The Laravel-to-pooler connection used `verify-full`. PostgreSQL reported that the pooler-to-database connection did not use PostgreSQL TLS during the check. [Supabase pooler SSL diagnostics](https://supabase.com/kb/troubleshooting/pg_stat_ssl-shows-ssl-false-when-connecting-via-the-connection-pooler-59edc3)
- The isolated PostgreSQL 17.12 Pest suite passed 98 tests with 906 assertions. Coverage includes authentication and roles, member management, pricing, payment verification and rollback, membership renewal, receipts, QR cards, visit idempotency and PostgreSQL amount and duration constraints.
- Independent PostgreSQL workers verified initial payment confirmation, renewal confirmation, a repeated check-in request and simultaneous staff check-ins. Each race produced one receipt and entitlement or one visit as applicable.
- Pint, PHPStan, Composer platform checks, TypeScript, ESLint, Vite+ checks and the production build passed.

## Phase 05 verification executed on 2026-12-12

- The Phase 04 regression baseline passed 85 tests before implementation. The complete isolated SQLite suite passed 97 Pest tests with 902 assertions. Coverage includes QR ownership and lifecycle, entitlement and privilege checks, manual lookup, payments, reporting dates, rate limiting and visit history.
- In disposable MariaDB, two concurrent submissions of the same request produced one visit. A second race using different administrators and request IDs inside the synthetic repeat window also produced one visit.
- Local Chromium rendered the member QR at 320 px and visit history at 390 px. Simulated camera tests covered denied permission, insecure-context guidance, camera selection, QR decoding and track release after stop, scan and navigation. The browser also verified the staff decision and manual duplicate handling. Physical webcams, USB scanners and deployed HTTPS remain unverified.
- Applied the QR identifier, gym visit and entry attempt migration to `jfitness` on MariaDB. All twelve migrations report `Ran`. Live entry remains disabled and the new visit and attempt tables contain no records.
- Pint, PHPStan, TypeScript, ESLint, Vite+ checks and the production build passed.

## Phase 04 verification executed on 2026-12-12

- Isolated SQLite Pest suite passed 85 tests with 706 assertions. The payment scenarios covered pending and rejected states, approval gating, initial and renewal date rules, day passes, rollback, ownership, invalid evidence, reference reuse, exact prices and business-date reconciliation.
- The disposable MariaDB 10.11.19 integration test held the member row lock while two confirmation workers started. In both the initial purchase and renewal scenarios, both workers returned the same receipt and only one new entitlement and confirmation event were recorded.
- Chromium checked mobile evidence upload and pending status, desktop admin confirmation, active member status, and printable receipt styling. The browser used synthetic records and the isolated test policy.
- Applied the Phase 04 migration to `jfitness` on MariaDB. All eleven migrations report `Ran`, live fulfillment remains disabled, and the new payment and receipt tables are empty.
- Pint, PHPStan, TypeScript, ESLint, Vite+ checks and the production build passed. Target-engine compatibility and physical-device testing were pending at this phase.

## Phase 03 verification executed on 2026-12-12

- The Phase 02 regression baseline passed all 52 tests before implementation. Phase 03 passed 73 Pest tests with 565 assertions on isolated SQLite, including account archival, role and ownership restrictions, offering availability, review decisions, exact price calculation, renewal requests and historical snapshots.
- Pint, PHPStan, TypeScript, ESLint, Vite+ checks and the production build passed.
- Applied the three migrations to MariaDB 10.11.19 in `jfitness`. The schema had zero existing member accounts at migration time. A rolled-back MariaDB exercise verified member uniqueness, exact request pricing and absence of entitlement creation.
- Chromium exercised the desktop admin directory and offering publication, and submitted a member request at 320 px. The member view showed pending payment and no membership entitlement.
- Deployment database compatibility was pending at this phase.

## Phase 02 verification executed on 2026-12-11

| Check                           | Result                                                                                                                                                                                                                                                                                                                         |
| ------------------------------- | ------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------ |
| Baseline                        | Phase 01 built successfully and all five baseline migrations were present before implementation.                                                                                                                                                                                                                               |
| `jfitness` migrations           | Both additive migrations ran on MariaDB 10.11.19. Verified the non-null `admin`/`member` enum column with default `member`, and the `contact_verifications` table. All seven migrations report `Ran`.                                                                                                                          |
| Pest on isolated SQLite         | 52 passed with 260 assertions. Coverage includes account registration, role tampering, admin and member login, remember-me, session rotation and logout, portal restrictions, verification expiry and attempt limits, resend throttling, password reset, profile and password updates, and dev seeding and admin provisioning. |
| PHP and frontend                | Pint, PHPStan, ESLint, TypeScript, Vite+ checks and the production build passed.                                                                                                                                                                                                                                               |
| Chromium with disposable SQLite | Admin dashboard and sidebar at 1440 px, admin drawer at 390 px, member dashboard at 320 and 390 px, role-specific profile and logout navigation, keyboard password visibility, registration and email verification using the local log transport. A login POST without a CSRF token returned 419.                              |

Physical mobile devices, other browser engines, production email delivery and deployment database compatibility were pending at this phase.

## Phase 01 verification executed on 2026-12-11

The starter tests cover registration, sign-in, password reset, email verification, two-factor authentication and account settings. `PortalAccessTest.php` checks that both portals require authentication, that the member portal requires verification and that verified accounts are denied admin access. These automated scenarios use synthetic records and an isolated SQLite database.

| Check                                         | Result                                                                                                                                           |
| --------------------------------------------- | ------------------------------------------------------------------------------------------------------------------------------------------------ |
| Composer validation and platform requirements | Passed on PHP 8.5.13.                                                                                                                            |
| Laravel database connection                   | Connected to `jfitness` over TCP on XAMPP MariaDB 10.11.19. The Laravel connection used UTC.                                                     |
| Laravel migrations                            | All five starter migrations ran. `migrate:status` reported all five as `Ran`.                                                                    |
| Laravel and Pest suite                        | 45 passed with 155 assertions.                                                                                                                   |
| PHP formatting and static analysis            | Pint passed. PHPStan reported zero errors.                                                                                                       |
| Frontend checks                               | ESLint, TypeScript checking and Vite+ formatting and lint checks passed.                                                                         |
| Production frontend build                     | Passed.                                                                                                                                          |
| Chromium smoke test                           | Rendered the welcome page at 1440 px and 390 px. Verified sign-in navigation, guest portal redirects, the manifest and both PNG icon dimensions. |

Physical-device installation, secure-context camera testing, offline behavior and deployment database compatibility were pending at this phase.

## Planned scenarios for later phases

The following scenarios await implementation and client policy decisions where applicable.

| Area          | Scenario                                                                                                              | Expected result                                                                                                                                                                     |
| ------------- | --------------------------------------------------------------------------------------------------------------------- | ----------------------------------------------------------------------------------------------------------------------------------------------------------------------------------- |
| Membership    | Submit a pending renewal, then have an admin confirm the payment.                                                     | The pending record does not change the membership. Confirmation applies the approved renewal exactly once.                                                                          |
| Payment       | Confirm the same payment concurrently and retry after a simulated failure.                                            | One receipt, one applicable activation or renewal, and one sale. Partial writes roll back.                                                                                          |
| QR entry      | Scan an eligible membership QR, an expired QR and an equipment QR. Attempt authorization without a server connection. | Only the eligible online scan creates an authorized visit.                                                                                                                          |
| Booking       | Submit parallel requests for the final slot and retry a successful booking.                                           | Capacity is respected, the retry creates no duplicate, and booking does not consume a session.                                                                                      |
| Attendance    | Confirm attendance twice for an eligible prepaid session.                                                             | The first confirmation consumes one session. The repeat leaves the balance unchanged.                                                                                               |
| Reporting     | Reconcile totals near the Manila business-date cutoff and process a late confirmation.                                | Each confirmed payment appears once under the approved business date. Service and method subtotals reconcile with receipts.                                                         |
| Authorization | Submit cross-account receipt requests, payment confirmations and private file URLs as a member.                       | Requests outside the member's authorized scope fail on the server.                                                                                                                  |
| PWA           | Install on supported mobile browsers over HTTPS, launch offline and test account changes and camera permission.       | The shell launches where supported, offline QR display follows the approved policy, private receipts and evidence stay out of caches, and camera failure has a clear recovery path. |
| Recovery      | Restore a synthetic backup and reconcile memberships, receipts, balances and sales with known test data.              | Restored totals and relationships match expectations and private files remain protected.                                                                                            |
