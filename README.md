# JFitness

JFitness is a gym management and monitoring system for JFitness Gym in Malaybalay City, Bukidnon. It will support membership management, session tracking and daily sales reporting through a shared Laravel application with the Android member app and web admin dashboard.

JFitness uses Supabase PostgreSQL for the member and admin portals, including payments, membership QR cards and visit history.

Members use the React Native Android app for account registration, email verification and sign-in. Administrators use the Inertia web dashboard. The public site provides gym information, rates, APK distribution when configured, and password recovery. [Mobile setup](mobile/README.md)

## Technology and prerequisites

- PHP 8.5, Composer 2 and Git. Enable `pdo_pgsql`, `curl`, `dom`, `fileinfo`, `intl`, `mbstring`, `openssl` and XML support including xmlwriter for QR images. Composer uses the `zip` extension or a supported archive extractor. The optional `pgsql` extension supports native PostgreSQL tooling in PHP.
- Node.js 26 and npm. The interface uses React 19, TypeScript, Inertia 3, Tailwind CSS 4 and shadcn/ui, built with Vite through Vite+. The backend uses Laravel 13 and Pest 4.
- A Supabase project for the app and a separate PostgreSQL instance for disposable tests. Laravel has its own development HTTP server.

## Local setup

Put PHP, Composer and Node on your PATH, then install the dependencies.

```powershell
php -v
php --ri pdo_pgsql
composer --version
node --version
npm.cmd --version
composer install
npm.cmd ci
if (-not (Test-Path -LiteralPath '.env')) {
    Copy-Item .env.example .env
    php artisan key:generate
}
```

Configure Laravel with the Supabase **Session pooler** parameters in `.env.example`. The application uses database `postgres`, private schema `jfitness`, and a restricted runtime role. Set `DB_SSLROOTCERT` to the downloaded Supabase CA and keep secrets in the untracked `.env`. Follow the runbook to provision the schema, migrate as the schema owner, and verify the connection. [Database runbook](docs/DATABASE.md)

## Development accounts

Set `JFITNESS_DEV_ADMIN_PASSWORD` and `JFITNESS_DEV_MEMBER_PASSWORD` in your untracked `.env` to separate passwords of 12–72 bytes. With `APP_ENV=local`, run the explicit development seeder after migrating.

```powershell
php artisan db:seed --class=DevelopmentAccountSeeder
```

Sign in with `admin@jfitness.test` for `/admin/dashboard` or `member@jfitness.test` for `/member/dashboard`. Use the passwords from your `.env`. The seeder creates verified synthetic accounts and preserves existing credentials on rerun. It refuses to run outside the local environment.

To exercise verification with Resend, use a synthetic member and an inbox allowed by the configured sender. Enter the code in the JFitness verification screen. A development command can check the published templates and send synthetic examples to one explicit recipient. [Resend configuration and testing](docs/RESEND.md)

Authorized server operators can provision a new Gym Admin with `php artisan jfitness:create-admin <email>`. The command prompts for the name and password. The new admin must sign in and verify the address. Public registration creates a Gym Member.

Set `APP_NAME` and `APP_BRAND_MARK` to configure the interface name and initials. Use a development Supabase project for shared synthetic records.

## Membership catalog

In the admin sidebar, use **Plans and day passes** to set offerings, **Rate categories** to define eligibility and **Promotions** to attach limited-time prices. Staff review requests under **Eligibility reviews**. For a demo, label examples as synthetic and use fictional terms. A verified member can browse the **Membership** area and submit a purchase or eligible renewal request. The quoted price and offering details are recorded when the request is submitted.

## Payments and fulfillment

Use **Payment methods** to configure gym-approved channels, then check **Payments** for pending transactions or use **Record front-desk cash**. Members open **Payments** to select a request, read the method instructions, and submit supporting information. Evidence accepts JPEG, PNG or WebP images up to 5 MiB and 6000 × 6000 pixels. It stays on the private evidence disk.

Confirmation is disabled by default. Enable `JFITNESS_FULFILLMENT_MODE=approved` only after JFitness confirms that the supported rules match its policy. Set `JFITNESS_FULFILLMENT_APPROVAL_REFERENCE` to the documented decision and supply the approved `JFITNESS_BUSINESS_CUTOFF` in Manila `HH:MM`. The supported rules are `start_on_confirmation` for initial purchases and day passes, `extend_from_plan_expiry` for early renewals, `restart_on_confirmation` for expired renewals and `clamp_to_last_day` for month end. The environment variable names are in `.env.example`. Other policies need an implementation change before live confirmation can be enabled.

Synthetic fulfillment runs only in `APP_ENV=testing` on the disposable loopback connection. The database runbook covers concurrent confirmation and entry checks. [PostgreSQL tests](docs/DATABASE.md#disposable-postgresql-tests)

## QR check-in

Members open **QR card** from the bottom navigation. Staff open **Check-in**, start the camera or submit a member number or keyboard-mode USB scanner input, then compare the displayed identity before selecting **Check entry**. Camera use requires browser permission and an HTTPS or trusted localhost context. For devices connecting over the gym network, serve the app over HTTPS. [Browser camera requirements](https://developer.mozilla.org/en-US/docs/Web/API/MediaDevices/getUserMedia)

Entry stays disabled until authorized operators set `JFITNESS_ENTRY_MODE=approved`, `JFITNESS_ENTRY_APPROVAL_REFERENCE`, and `JFITNESS_ENTRY_REPEAT_SECONDS` to the gym’s approved duplicate window. Set `JFITNESS_ENTRY_RULES` to a JSON array matching the applicable offering IDs and exact historical privilege text. A fictional weekday rule looks like this.

```dotenv
JFITNESS_ENTRY_RULES='[{"offering_id":42,"service_type":"membership","privileges":"Fictional staffed access","windows":[{"days":[1,2,3,4,5],"opens":"06:00","closes":"22:00"}]}]'
```

Days run from Monday `1` through Sunday `7` in Manila. A rule selects either approved `windows` or `"all_day":true`. Windows include opening and exclude closing. Use `24:00` for the end of a day and a second window for access after midnight. The example is synthetic. Confirm the actual privileges, hours, repeat-visit window and front-desk identity procedure with JFitness before enabling entry.

## Coaches, training and bookings

Open **Training calendar** in the admin sidebar to configure services, coach profiles, scheduled sessions and prepaid packages. Members open **Training** for classes, personal training, coaches, packages and bookings. The session fee is shown for reference. Reserving a session uses an eligible prepaid credit and reduces the balance only when staff confirm attendance.

Live package purchases, activation and reservation require the gym's approved training policy and an approved payment setup for purchases. To enable the supported training policy, set `JFITNESS_TRAINING_MODE=approved`, supply `JFITNESS_TRAINING_APPROVAL_REFERENCE`, and set `JFITNESS_TRAINING_VALIDITY_RULE=confirmation_to_expiry_by_session_start` if the gym approves that rule. An active member's package starts at payment confirmation. An eligible session must start before it expires, and monthly validity clamps to the last valid Manila calendar day when needed. An approved cancellation cutoff can be set in whole minutes with `JFITNESS_TRAINING_CANCELLATION_MINUTES`. The approved missed-session option `JFITNESS_TRAINING_MISSED_RULE=record_only` releases the hold after staff record the outcome and keeps the remaining balance. Refunds, credit reinstatement, cancellation of sessions with bookings and other exceptions require a further client decision.

Booking confirmations and cancellations queue Resend emails after commit. The Resend runbook covers transactional templates, the dedicated queues, password recovery and signed delivery updates. Scheduled reminders remain future work. [Resend operations](docs/RESEND.md)

## Frontend branding

The public site, account screens and admin shell use the official JFitness artwork. See the [branding guide](docs/BRANDING.md) for asset sources, the Android download configuration and the Resend dashboard rollout.

## Mobile REST API

The upcoming Android client uses the versioned Laravel API and Sanctum. See the [API contract](docs/mobile-api.md) for endpoint examples, disposable local-device setup, and the Postman collection.

## Run and verify

Run `php artisan serve` and `npm.cmd run dev` in separate PowerShell windows, then open `http://localhost:8000`. `npm.cmd run build` followed by `php artisan serve` also works with compiled assets. Run `php artisan queue:work` in a separate terminal when exercising features that enqueue jobs.

```powershell
composer check-platform-reqs
composer lint:check
composer types:check
npm.cmd run lint
npm.cmd run types:check
npm.cmd run check
npm.cmd run build
php artisan test
```

Build assets before HTTP tests so Laravel can resolve the Vite manifest. Set the `JFITNESS_TEST_DB_*` variables for a disposable loopback PostgreSQL database before running the suite. [PostgreSQL tests](docs/DATABASE.md#disposable-postgresql-tests)

## Version control

To connect a private remote, create an empty **private** repository in GitHub, then use its URL in the following commands.

```powershell
git remote add origin <private-repo-url>
git push -u origin main
```

See the [requirements](docs/REQUIREMENTS.md), [architecture](docs/ARCHITECTURE.md), [roadmap](docs/ROADMAP.md), [changelog](docs/CHANGELOG.md) and [acceptance tests](docs/ACCEPTANCE-TESTS.md).
