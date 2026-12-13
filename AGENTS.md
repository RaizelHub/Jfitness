# Working on JFitness

- Use the existing Laravel, Fortify, Inertia, React, TypeScript, Tailwind and shadcn/ui stack. Run business rules and authorization on the server.
- Keep the web admin in Inertia. The member app uses React Native, Expo and TypeScript with a Laravel REST API. Restrict web sign-in and dashboards to gym administrators. Keep the public website and password recovery available. Keep shared notification and business services independent of web controllers.
- Keep the mobile member API under /api/v1. Use scoped Sanctum bearers, explicit response fields and the existing policies and transaction services. Update the [mobile API contract](docs/mobile-api.md) when endpoints change.
- Keep the Android member app in `mobile/` with its own lockfile and Expo tooling. Build it against the versioned Laravel API. Store member and verification tokens only in SecureStore and use the [mobile setup and checks](mobile/README.md).
- Use Laravel's membership dates, balances and price quotes in the Android dashboard and membership screens. Keep expired members eligible to sign in and review their options. Purchase and renewal requests await payment confirmation by gym staff.
- Use the existing opaque QR credential on the member card. Clear private query data on logout and account changes. Cached cards are presentation only. Laravel revalidates member, QR, entitlement and duplicate-visit rules at every admin check-in.
- Mobile payment uploads use the existing private evidence disk. The client displays server quotes and payment states; only gym staff confirm payments and activate memberships. Reservations do not grant entry or deduct credits; only staff-recorded attendance may consume one eligible credit once.
- Follow `docs/ROADMAP.md` and `docs/REQUIREMENTS.md` for phase boundaries. Keep routes role-scoped and protect record access with policies.
- Store timestamps in UTC and use `Asia/Manila` for business dates. Use exact arithmetic and transactional writes for financial features.
- Use synthetic development records. Keep credentials, production data and verification codes out of Git and artifacts. Keep private evidence outside the public web root.
- Use the Supabase PostgreSQL session pooler and private `jfitness` schema for the app. Preserve the archived source database and avoid destructive migration commands on managed data. The automated suite uses a separate disposable loopback PostgreSQL database.
- Build assets before running HTTP tests. Run PHP tests and Pint, TypeScript, ESLint and the frontend build before committing.
- Use the official JFitness artwork in `public/brand`, the orange and neutral design tokens, and the [branding guide](docs/BRANDING.md). Label generated gym imagery as illustrative. Keep website and email claims aligned with verified features and gym information.
