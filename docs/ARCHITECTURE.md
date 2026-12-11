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

The `/member` area is available to authenticated, verified accounts in Phase 01. `/admin` requires authentication, verification and the `access-admin` Laravel ability. The ability denies all accounts in Phase 01. Phase 02 will use a persisted admin role and server-side checks. Future record-level access will use policies that validate ownership or an authorized administrative action. Self-registration uses the Fortify allowlist for name, email and password.

## Database, timestamps and money

- Local development uses the `mysql` Laravel connection with the `jfitness` XAMPP MariaDB database. Keep migrations portable and verify them on the target MySQL version before deployment. Run integration tests for locking, unique constraints and concurrency on that engine. The fast test suite uses in-memory SQLite.
- Store timestamps in UTC. Laravel uses UTC and the MySQL connection sets its session to UTC. Convert business input and display with `config('app.business_timezone')`, which defaults to `Asia/Manila`. Compute local day boundaries in Manila time, then translate them into UTC for queries. Business-date cutoff rules require approval.
- Represent PHP amounts with `DECIMAL` columns and exact arithmetic, such as decimal math or integer centavos. Define rounding where required before implementation. Enforce transaction-level idempotency through unique business keys and transactions.

## Security and private files

Inertia runs under Laravel's web middleware, including session and CSRF controls. Fortify provides hashed passwords, authentication rate limiting, verification, password reset, optional two-factor authentication and passkeys. The local environment uses encrypted database sessions and HTTP-only SameSite=Lax cookies. Enable secure cookies and disable debug under HTTPS in deployment. Keep secrets in the runtime environment.

Laravel's `local` disk points to `storage/app/private`, outside the public web root. Use this location or equivalent private storage for future evidence and attachments. Validate uploads server-side and deliver them through authorized controllers. Reserve the public disk for explicitly public assets.

## PWA

The web manifest starts at `/member` and provides standalone mode and app icons. Authentication and verification still run on launch. Phase 11 will implement a scoped service worker and minimize offline data. Keep authenticated responses, receipts and evidence out of caches. Evaluate any offline membership QR design for expiration and clearing on logout or account change. A scanner must contact Laravel to authorize entry. Validate installation, camera access and any service worker on physical devices over HTTPS. Loopback is suitable for supported desktop development scenarios. [MDN PWA installation requirements](https://developer.mozilla.org/en-US/docs/Web/Progressive_web_apps/Guides/Making_PWAs_installable)
