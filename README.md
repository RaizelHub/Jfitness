# JFitness

JFitness is a gym management and monitoring system for JFitness Gym in Malaybalay City, Bukidnon. It will support membership management, session tracking and daily sales reporting through a shared Laravel application with a mobile-first member portal and a desktop-oriented admin area.

Phase 05 adds digital membership QR cards, front-desk entry validation and visit history to the member and admin portals.

## Technology and prerequisites

- Windows, VS Code and Git. PHP 8.5 and Composer 2. Use the PHP executable configured for XAMPP.
- Enable PHP's `pdo_mysql` for XAMPP and `pdo_sqlite` for isolated tests, along with `curl`, `dom`, `fileinfo`, `intl`, `mbstring`, `openssl` and XML support. Composer uses the `zip` extension or a supported archive extractor.
- Node.js 26 and npm. The interface uses React 19, TypeScript, Inertia 3, Tailwind CSS 4 and shadcn/ui, built with Vite through Vite+. The backend uses Laravel 13 and Pest 4.
- XAMPP MariaDB and phpMyAdmin. Apache is needed for local phpMyAdmin when XAMPP hosts it. Laravel has its own development HTTP server.

## Local setup

Add the XAMPP PHP folder to your PATH for the current PowerShell session. The example uses the path on the development machine.

```powershell
$env:Path = 'D:\xammp\php;' + $env:Path
php -v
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

Start MySQL in the XAMPP Control Panel. Open `http://localhost/phpmyadmin` after starting Apache if you need to inspect the local schema. Use the existing `jfitness` database, or create `jfitness` with `utf8mb4` on a new development machine. Set the following values in your untracked `.env` and enter your own local password if required.

```dotenv
APP_NAME=JFitness
APP_ENV=local
APP_DEBUG=true
APP_URL=http://localhost:8000
APP_BUSINESS_TIMEZONE=Asia/Manila
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=jfitness
DB_USERNAME=root
DB_PASSWORD=
```

Verify you are connected to the intended database and inspect any existing schema before applying pending migrations.

```powershell
php artisan tinker --execute='dump(DB::selectOne("SELECT DATABASE() AS schema_name, VERSION() AS server_version"));'
php artisan migrate
php artisan migrate:status
```

## Development accounts

Set `JFITNESS_DEV_ADMIN_PASSWORD` and `JFITNESS_DEV_MEMBER_PASSWORD` in your untracked `.env` to separate passwords of 12–72 bytes. With `APP_ENV=local`, run the explicit development seeder after migrating.

```powershell
php artisan db:seed --class=DevelopmentAccountSeeder
```

Sign in with `admin@jfitness.test` for `/admin/dashboard` or `member@jfitness.test` for `/member/dashboard`. Use the passwords from your `.env`. The seeder creates verified synthetic accounts and preserves existing credentials on rerun. It refuses to run outside the local environment.

To exercise verification, register a new synthetic member. Get the six-digit code from the local Laravel log under `storage/logs/` when using `MAIL_MAILER=log`. Password reset links use the same local mail transport by default. Keep logs private. Set `CONTACT_VERIFICATION_MAILER` to select a different configured Laravel mailer for verification. Email sender and deployment transport still require client confirmation.

Authorized server operators can provision a new Gym Admin with `php artisan jfitness:create-admin <email>`. The command prompts for the name and password. The new admin must sign in and verify the address. Public registration creates a Gym Member.

Set `APP_NAME` and `APP_BRAND_MARK` to configure the interface name and initials. Test against the deployment version of MySQL before release, especially for transactional and concurrency-sensitive features.

## Membership catalog

In the admin sidebar, use **Plans and day passes** to set offerings, **Rate categories** to define eligibility and **Promotions** to attach limited-time prices. Staff review requests under **Eligibility reviews**. For a demo, label examples as synthetic and use fictional terms. A verified member can browse the **Membership** area and submit a purchase or eligible renewal request. The quoted price and offering details are recorded when the request is submitted.

## Payments and fulfillment

Use **Payment methods** to configure gym-approved channels, then check **Payments** for pending transactions or use **Record front-desk cash**. Members open **Payments** to select a request, read the method instructions, and submit supporting information. Evidence accepts JPEG, PNG or WebP images up to 5 MiB and 6000 × 6000 pixels. It stays on the private evidence disk.

Confirmation is disabled by default. Enable `JFITNESS_FULFILLMENT_MODE=approved` only after JFitness confirms that the supported rules match its policy. Set `JFITNESS_FULFILLMENT_APPROVAL_REFERENCE` to the documented decision and supply the approved `JFITNESS_BUSINESS_CUTOFF` in Manila `HH:MM`. The supported rules are `start_on_confirmation` for initial purchases and day passes, `extend_from_plan_expiry` for early renewals, `restart_on_confirmation` for expired renewals and `clamp_to_last_day` for month end. The environment variable names are in `.env.example`. Other policies need an implementation change before live confirmation can be enabled.

Synthetic fulfillment is restricted to `APP_ENV=testing` on an in-memory SQLite database or explicitly named disposable payment-test databases. Run the concurrent confirmation checks with `php tests/Integration/payment-concurrency.php` after migrating a fresh `jfitness_payment_test_<12 hex>` MariaDB or MySQL schema and setting `JFITNESS_FULFILLMENT_MODE=synthetic` and a fictional `JFITNESS_BUSINESS_CUTOFF`. The harness refuses to run against `jfitness`.

## QR check-in

Members open **QR card** from the bottom navigation. Staff open **Check-in**, start the camera or submit a member number or keyboard-mode USB scanner input, then compare the displayed identity before selecting **Check entry**. Camera use requires browser permission and an HTTPS or trusted localhost context. For devices connecting over the gym network, serve the app over HTTPS. [Browser camera requirements](https://developer.mozilla.org/en-US/docs/Web/API/MediaDevices/getUserMedia)

Entry stays disabled until authorized operators set `JFITNESS_ENTRY_MODE=approved`, `JFITNESS_ENTRY_APPROVAL_REFERENCE`, and `JFITNESS_ENTRY_REPEAT_SECONDS` to the gym’s approved duplicate window. Set `JFITNESS_ENTRY_RULES` to a JSON array matching the applicable offering IDs and exact historical privilege text. A fictional weekday rule looks like this.

```dotenv
JFITNESS_ENTRY_RULES='[{"offering_id":42,"service_type":"membership","privileges":"Fictional staffed access","windows":[{"days":[1,2,3,4,5],"opens":"06:00","closes":"22:00"}]}]'
```

Days run from Monday `1` through Sunday `7` in Manila. A rule selects either approved `windows` or `"all_day":true`. Windows include opening and exclude closing. Use `24:00` for the end of a day and a second window for access after midnight. The example is synthetic. Confirm the actual privileges, hours, repeat-visit window and front-desk identity procedure with JFitness before enabling entry.

For a concurrency check, use the same disposable MariaDB setup as the payment harness. Also set `JFITNESS_ENTRY_MODE=synthetic` and a fictional repeat window such as 30 seconds, then run `php tests/Integration/entry-concurrency.php`. The entry harness sets fictional access rules for its fixtures and refuses to use the `jfitness` schema.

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

Run the build before HTTP feature tests so the test runner can resolve the Vite manifest. The automated tests use in-memory SQLite. The MariaDB connection and migrations are verified separately.

## Version control

To connect a private remote, create an empty **private** repository in GitHub, then use its URL in the following commands.

```powershell
git remote add origin <private-repo-url>
git push -u origin main
```

See the [requirements](docs/REQUIREMENTS.md), [architecture](docs/ARCHITECTURE.md), [roadmap](docs/ROADMAP.md), [changelog](docs/CHANGELOG.md) and [acceptance tests](docs/ACCEPTANCE-TESTS.md).
