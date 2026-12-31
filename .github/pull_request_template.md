## Summary

<!-- Briefly describe what this PR changes and why. Keep it aligned with the Conventional Commits PR title. -->

Fixes #

## Type & Scope

- [ ] Backend / Security (`@Adamskiee`)
- [ ] Frontend / Design (`@jerish19`)
- [ ] Shared boundary or docs (`docs/architecture.md`, `docs/interfaces.md`, `docs/database.md`)
- [ ] Breaking change (`!` in PR title and `BREAKING CHANGE:` footer below)

## Review Checks

Mark checks that do not apply as N/A with a brief note.

### Auth & Privacy
- [ ] Returns `404` for missing or non-member group resources to avoid leaking existence, and `403` only where authorized membership is confirmed but the role or state forbids the action
- [ ] Group-scoped routes enforce `EnsureActiveGroupMember` and nested bindings use `scopeBindings()`
- [ ] Authorization runs before validation reveals resource state

### Transactions, Locking & PostgreSQL Compatibility
- [ ] Multi-step mutations run inside an atomic database transaction with consistent lock ordering
- [ ] Events, jobs, and external notifications dispatch after commit
- [ ] Migrations, raw SQL, and queries are compatible with PostgreSQL 16 (not just SQLite)

### Payload Allowlist & Contract Parity
- [ ] Request validation and model writes use explicit allowlists (no unguarded mass assignment)
- [ ] Responses hide sensitive fields and match shared contracts and TypeScript types
- [ ] Updated `docs/interfaces.md` or `docs/database.md` if contracts or schema changed

## Cross-Layer Handoff

<!-- Complete when backend or frontend lands ahead of the other layer, or write "N/A". -->

- **Routes & Methods:**
- **Inertia Component:**
- **Prop Contract:**
- **Validation & Error States:** (loading, empty, validation errors, `403`, `404`, read-only/restricted)
- **Seeded Accounts / URLs:**

## Verification & Test Evidence

<!-- Note which CI checks and local tests ran, or explain what could not be verified. -->

- [ ] `lint-php` (`./vendor/bin/pint --test`, `composer analyse`, `composer audit --locked`)
- [ ] `lint-js` (`npm run lint`, `npm run format:check`, `npm run types`, `npm audit --omit=dev --audit-level=high`)
- [ ] `test-php` (`php artisan test` against PostgreSQL 16)
- [ ] `test-js` (`npm run test`)
- [ ] `build-and-e2e` (`npm run build`, `npm run test:e2e` against PostgreSQL 16)
- [ ] `docker-build` (`docker build -t scola:ci .`)

**Notes / Manual Smoke Test Steps:**

<!-- Paste exact commands, scratch fixture setup, cleanup, and pass/fail criteria for manual-only checks, or write "N/A — covered by automated tests". -->
