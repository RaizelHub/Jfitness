# Working on JFitness

- Use the existing Laravel, Fortify, Inertia, React, TypeScript, Tailwind and shadcn/ui stack. Run business rules and authorization on the server.
- Follow `docs/ROADMAP.md` and `docs/REQUIREMENTS.md` for phase boundaries. Keep routes role-scoped and protect record access with policies.
- Store timestamps in UTC and use `Asia/Manila` for business dates. Use exact arithmetic and transactional writes for financial features.
- Use synthetic development records. Keep credentials, production data and verification codes out of Git and artifacts. Keep private evidence outside the public web root.
- Use the existing `jfitness` XAMPP schema for development. Never reset it or run destructive migration commands. The automated suite uses in-memory SQLite.
- Build assets before running HTTP tests. Run PHP tests and Pint, TypeScript, ESLint and the frontend build before committing.
