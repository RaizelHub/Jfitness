# JFitness Development Status

Updated 2026-12-13. This checkpoint records implemented work and checks actually run in the current environment.

| Phase | Status | Checkpoint |
| --- | --- | --- |
| 06E | Existing implementation present | Mobile auth screens, SecureStore session state, and versioned auth API are present. Prior phase checkpoint: `1774cc1`. |
| 06F.1 | Existing implementation present | Member dashboard and server-backed membership screens are present. Prior phase checkpoint: `c11b31b`. |
| 06F.2 | Existing implementation present | QR card, visit history, and admin check-in integration are present. Prior phase checkpoint: `849c76a`. |
| 06F.3 | Implemented; backend verification blocked | Mobile payment submission, payment history, receipt view, and PDF share are implemented. Node test runner (2 suites, 4 tests), TypeScript, ESLint, dependency compatibility check, and Android JS export pass. Laravel tests could not start because `vendor/autoload.php` is absent. Commit: `c7c102d`. |
| 06F.4 | Implemented; backend verification blocked | Mobile schedule, reservations, booking history/cancellation, attendance, and prepaid balances use existing versioned API routes. Laravel regression tests cannot bootstrap because `vendor/autoload.php` is absent. Commit: `2f10f59`. |
| 06F.5 | Partially verified; blocked | TypeScript, ESLint, 4 mobile unit tests, Expo dependency check, Android JS bundle export, and `git diff --check` pass. Expo Doctor could not be fetched from npm due unavailable registry DNS/network. Laravel feature tests could not start because `vendor/autoload.php` is absent. No standalone APK build, live Supabase test, or physical Android QR scan was performed. |
| Official Rates Seeder | Implemented; DB test requires `jfitness_test_*` | Added `JFitnessRatesSeeder` (6 official rates in PHP centavos, idempotent, conflict-safe) registered in `DatabaseSeeder` and `tests/Feature/Membership/JFitnessRatesSeederTest.php`. Pest execution blocked without a local `jfitness_test_<12 hex>` PostgreSQL database. |

## Data and security

- Laravel remains authoritative for price quotes, payment proof validation, payment confirmation, booking eligibility, capacity, cancellation, attendance, and prepaid deductions.
- Payment evidence uses the existing private Laravel disk. The mobile app receives only the evidence-present flag.
- Receipt PDF output is generated from the owner-authorized saved receipt resource and handed to Android's share sheet.
- The mobile client does not display coach details or treat a booking as gym-entry authorization.
- No Supabase reset, migration, or other managed-database write was performed for phases 06F.3–06F.5.

## Remaining verification

Install the repository's PHP dependencies (`composer install`) before running tests. Then configure `JFITNESS_TEST_DB_*` for an uncached loopback PostgreSQL database named `jfitness_test_<12 hex>` and run `php artisan test --compact tests/Feature/Mobile/ApiTest.php tests/Feature/Training/TrainingWorkflowTest.php`. The test harness rejects other database targets. Do not point test settings at Supabase. These backend integration tests remain unverified.

Run `npx expo-doctor` from `mobile/` with npm registry access, then use EAS to produce an internal standalone APK after credentials are configured. Scan the member's QR from a physical Android phone against the admin dashboard on the same reachable LAN; that device test remains outstanding.

The installed Git remote is public. Subphase commits can be created locally, but they must not be pushed to that remote.
