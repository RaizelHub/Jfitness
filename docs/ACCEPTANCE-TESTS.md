# Acceptance tests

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

Physical-device installation, secure-context camera testing, offline behavior and deployment MySQL compatibility are future checks.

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
