# Architecture

JFitness is a single-site modular monolith. Laravel owns authentication, authorization, validation, persistence and business rules. Inertia renders React pages within the same session and request lifecycle. TypeScript types describe page props and client interactions. Vite builds the UI and Wayfinder generates typed links from Laravel routes. Tailwind and shadcn/ui provide common controls and styling.

## Code organization

| Location                                                                        | Purpose                                                                                |
| ------------------------------------------------------------------------------- | -------------------------------------------------------------------------------------- |
| `app/Models`, `app/Enums`                                                       | Eloquent records and domain enum types as modules are added.                           |
| `app/Services`, `app/Policies`                                                  | Transactional business operations and record-level authorization as modules are added. |
| `app/Http/Controllers`, `app/Http/Requests`, `app/Http/Middleware`              | Request handling, form validation and HTTP middleware.                                 |
| `routes/admin.php`, `routes/member.php`                                         | Named route groups with their URL prefixes and server-side access controls.            |
| `database/migrations`, `database/factories`, `database/seeders`                 | Schema, synthetic test records and explicit development seeding.                       |
| `resources/js/components`, `resources/js/hooks`, `resources/js/types`           | Reusable UI, hooks and TypeScript types.                                               |
| `resources/js/pages/admin`, `resources/js/pages/member`, `resources/js/layouts` | Desktop-oriented admin and mobile-first member shells and pages.                       |
| `tests/Feature`, `tests/Unit`, `docs`                                           | Automated tests and technical documentation.                                           |

Verified members use `/member/dashboard` and `/member/profile`. Verified admins use `/admin/dashboard` and `/admin/profile`. Laravel applies `auth`, a role-specific `can` ability backed by `UserPolicy`, and `verified` to each route group. The shared `/dashboard` entry resolves the user's role on the server. The shared profile action updates only the session owner's validated name and email, and unverified accounts can use it to correct their address.

`users.role` accepts `admin` or `member` and defaults to `member` for existing records and new registrations. The PHP `UserRole` enum mirrors the database constraint. Role and verification fields are outside the public input allowlist. Admin provisioning requires access to the application server console. Coach records will be profiles managed by the gym.

The admin shell uses shadcn's collapsible sidebar and account menu. Planned sidebar groups cover Membership, Operations, Finance, Equipment and Administration as those modules ship. The member shell uses safe-area-aware bottom navigation for Home and Profile. Bookings, QR Card and Explore become navigation destinations when their backend features exist. Dashboard summaries use explicit unavailable states.

## Database, timestamps and money

- Laravel connects to Supabase PostgreSQL through the TLS-verified Session pooler. A private `jfitness` schema holds the application tables and migration history. A restricted login serves application requests. The schema owner applies migrations. The app database is separate from the disposable loopback PostgreSQL database used by Pest and the worker-race harnesses. [Database runbook](DATABASE.md)
- Laravel and the PostgreSQL session use UTC. Convert business input and display with `config('app.business_timezone')`, which defaults to `Asia/Manila`. Compute local day boundaries in Manila, then translate them into UTC for queries. Business-date cutoff rules require approval.
- Store money as exact integer centavos in `BIGINT` and use check constraints for nonnegative amounts. PostgreSQL's signed types and explicit checks preserve the application ranges. Read Committed transactions, row locks and unique keys protect payment and visit idempotency.

## Security and private files

Inertia runs under Laravel's web middleware, including session and CSRF controls. Fortify provides hashed passwords, remember-me, session rotation and logout invalidation, login throttling, password recovery, two-factor authentication and passkeys. The local environment uses encrypted database sessions and HTTP-only SameSite=Lax cookies. Enable secure cookies and disable debug under HTTPS in deployment. Keep secrets in the runtime environment.

Supabase supplies PostgreSQL. Laravel remains responsible for authentication and authorization. The application schema grants access to the schema owner and the runtime role. Supabase Data API roles lack access to the schema, its tables and its sequences.

Contact verification uses six-digit email codes that expire after ten minutes. Laravel stores a keyed digest and permits five incorrect attempts per code. A user can resend after 60 seconds, subject to five resend requests per hour. Issuance and consumption lock the relevant account row. Successful verification removes the challenge, and email changes invalidate both the challenge and verified status. Use a configured email mailer in deployment and Laravel's log transport for local development. Client decisions remain open for the production mail provider and sender, and for any later requirement to verify phone numbers or use SMS.

Laravel's `local` disk points to `storage/app/private`, outside the public web root. Use this location or equivalent private storage for future evidence and attachments. Validate uploads server-side and deliver them through authorized controllers. Reserve the public disk for explicitly public assets.

## Membership catalog

- Each member user gets one `members` profile and a unique server-generated number. The migration backfills existing accounts. Admins can correct names and archive accounts with a reason and audit record. Ownership, approved roles and archival are enforced in Laravel. Account state is separate from entitlement validity.
- `service_offerings` covers plans and day passes. `rate_categories` and `offering_rates` configure category prices. `member_rate_verifications` records the decision, reviewer, timestamp and whether required identification was checked. Staff record the outcome of identification review and keep documents outside this workflow. `promotions` link to one or more offerings and may require an approved category.
- Store PHP amounts in integer centavos and percentage discounts in basis points. Quoting uses one price option at a time, with availability evaluated on the Manila calendar date. The server locks the member and offering to submit a pending request and stores the original terms and price as a snapshot. Only later payment confirmation can create entitlements.
- `membership_terms` holds UTC bounds and a historical snapshot. Status is derived from stored bounds. The start is inclusive and the stored end is exclusive. The rules that calculate the actual end and renewal dates require approval. The workspace contained no manuscript ERD file to compare against directly.

## Payments, fulfillment and receipts

- `payment_methods` configures available channels. `payments` references the original purchase and method, and records the actor, decision, exact amount, and method snapshot. `payment_status_history` records each transition. A nullable normalized reference key is unique within a method when that method requires reliable references. Reservations remain after rejection. Members can submit a corrected reference on an unpaid request.
- Submission and review lock the member before locking the purchase and payment or method. Confirmation reads the original quote, writes one membership term or day-pass entitlement, one receipt, a confirmed payment state and paid purchase state in one transaction. Uniqueness on the receipt’s payment and purchase, and on the entitlement’s purchase, protects retries and concurrent requests. Daily sales can reconcile confirmed receipts by business date and method in Phase 07.
- `FulfillmentPolicy` blocks confirmation when live decisions are unconfigured. The synthetic mode works only on isolated testing databases. Confirmation stores the policy reference internally and records UTC times and a Manila business date. Receipts are internal payment acknowledgments, with their own snapshot and printable view.
- Payment evidence uses a dedicated private disk. Laravel validates raster MIME type, dimensions and size. The viewer checks payment ownership or the Gym Admin role, serves the content with restrictive headers, and leaves the storage path out of frontend props. Payment and receipt pages request no-store responses and use encrypted Inertia history.

## Member mobile application

Phase 11 will use React Native, Expo and TypeScript for the member app. Laravel will expose REST endpoints over its existing authorization and business services. The admin dashboard and current web member portal use Inertia. The mobile client will be able to use verified App Links or Universal Links with the current secure web route as a fallback for password reset. Evaluate offline QR display and clearing on logout or account change separately. A scanner must contact Laravel to authorize entry.

## Transactional email

The shared Resend service accepts typed template variables from persisted events. OTP delivery remains synchronous. Business notifications are queued after commit, using a unique event key and a PostgreSQL delivery record. A job carries only the delivery ID. Signed Resend webhooks record delivery outcomes separately from the send API response. Reminder eligibility and delivery services can be called by a future scheduler or backend API. [Resend configuration and queue operations](RESEND.md)

## Coaches, training and attendance

- Staff manage profiles, private raster photos, weekly Manila availability and named group or individual services. Scheduling locks the affected coach rows in ID order. It rejects overlapping sessions and requires the full session to fit the coach's availability. Individual sessions have one slot. Scheduled instants use UTC.
- An existing service offering carries the package price and validity length. The purchase snapshot holds credits and eligible training services. Manual confirmation locks the same member, purchase and payment rows as gym memberships. It atomically creates one prepaid balance and one receipt. A receipt references either a membership term or a prepaid balance. Uniqueness protects retries and payment races.
- Reservation locks the member and session before checking capacity and selecting the earliest-expiring eligible package with usable credit. One reserved booking holds a slot and one credit. Separately, an attendance outcome can deduct the credit and write a balance-before/balance-after ledger entry within the same transaction. The database constrains balances, outcomes and noncancelled bookings. Cancelled reservations release their holds and preserve their history. A recorded missed session releases its credit hold. QR check-in uses gym entitlements and never changes prepaid balances.
- Staff may close bookings to new reservations. Sessions with booking history retain their schedule. Cancellation, missed-session handling and training-package validity require explicit gym policy configuration.
- Training lifecycle events carry member, booking or package identifiers and dispatch after commit. Booking confirmation and cancellation queue email. A separate reminder scheduler remains future work.

## Entry and visits

- `member_qr_identifiers` stores a SHA-256 lookup digest of a 256-bit random identifier and encrypted display text. Each member has at most one active identifier. Revocation records the actor and time and removes the display text while retaining the digest for rejection. The `jfitness:member:v1:` payload contains only the namespace and an opaque token. The member card uses a private, no-store response and encrypted Inertia history.
- The front desk previews an identity and submits an explicit decision request. The server locks the member, checks the current identifier and account, then selects an eligible paid membership or day pass backed by a confirmed payment and matching receipt. Stored UTC term bounds govern validity. Access also requires an approved offering rule that matches the saved entitlement privileges and Manila time window. Member-number lookup uses the same service.
- `gym_visits` stores the member, entitlement, admin, method and UTC timestamp with the Manila calendar reporting date. `entry_attempts` separately records staff decisions and reasons without raw scans. A unique staff/request key handles retries. The member lock and the approved repeat window handle simultaneous scans with different request IDs. Visit totals measure check-ins and preserve all prepaid-session balances.
- ZXing Browser was selected over a separate camera wrapper and encoder because its QR reader and writer support local browser processing and explicit scanner shutdown in one dependency. Camera frames stay in the browser. Phase 11 can reuse the QR display with its approved offline policy. [ZXing Browser releases](https://github.com/zxing-js/browser/releases)
