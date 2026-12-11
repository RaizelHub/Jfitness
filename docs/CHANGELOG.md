# Changelog

## Phase 01 · 2026-12-11

- Adopted the official Laravel React starter kit at revision `528c23be248f19a316048a1f8fbe3f74d6c73807` and retained the Fortify authentication and account flows.
- Configured local XAMPP MariaDB with the `jfitness` database, UTC storage and `Asia/Manila` business time.
- Added server-side portal authorization, minimal JFitness pages and a web manifest for the member portal.
- Added Pest, portal access tests and ESLint. See [acceptance tests](ACCEPTANCE-TESTS.md) for verification and future scenarios.
- Applied all five starter migrations to `jfitness`. Verified the production build, lint and type checks, and 45 passing automated tests.
