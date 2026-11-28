# CI: GitHub Actions and Docker Compose integration tests

**Status:** accepted (2026-11-25)  
**Phase:** 5 Infrastructure

**Context:** Local topology ADR-0066; security gates ADR-0048 (**S1–S4 remain blocking**); PHPUnit includes auth/IDOR coverage ADR-0044; Messenger sync default ADR-0052 with RabbitMQ available ADR-0066.

**Decision — platform:** **GitHub Actions** on every **pull request** (and equivalent triggers on default branch — exact workflow map **OPEN**).

**Decision — backend integration job (Option A):**

- Start **full Docker Compose** stack with all **six** services: PostgreSQL, PHP-FPM, Nginx, Redis, RabbitMQ, Mailpit (same topology as ADR-0066).
- **Wait for health checks** before test steps run.
- **Composer install** (inside PHP container or documented equivalent).
- Run **database migrations**.
- Run **`phpunit`** as **S4** (blocking).

**Decision — integration vs unit tests:**

- **Integration tests** that need infrastructure MUST use **real** PostgreSQL, Redis, RabbitMQ, and Mailpit where relevant — **no** silent downgrade to mocks for those scenarios in CI.
- **Exercise Symfony Messenger transport wiring against real RabbitMQ** in CI when tests cover async dispatch (approved async workloads only per ADR-0066).
- **Unit / pure domain tests** MUST stay **isolated and fast** — they **must not** require external services unless a test is explicitly classified as integration.

**Decision — test data and DB state:**

- CI database and fixtures MUST be **isolated per run** and **deterministic** (repeatable pass/fail).
- Exact mechanisms (dedicated DB per job, transaction rollback strategy, fixture bundles, `APP_ENV=test` conventions) **OPEN** until implementation.

**Decision — parallel blocking jobs:**

Run in **parallel** where practical:

| Job / step | Maps to | Merge |
| --- | --- | --- |
| `composer audit` | **S1** | **Block** |
| `npm audit` | **S2** | **Block** |
| Gitleaks (or equivalent) | **S3** | **Block** |
| Compose + migrate + PHPUnit | **S4** | **Block** |

**Decision — frontend blocking checks (every PR):**

| Step | Merge |
| --- | --- |
| `npm ci` | **Block** on failure |
| `npm run lint` | **Block** |
| `npm run typecheck` | **Block** |
| `npm run build` | **Block** |

Frontend jobs run **without** requiring full Compose unless a future decision ties E2E to containers.

**Decision — non-weakening of S1–S4:**

- This ADR **adds** infra and frontend quality gates; it **does not** remove, defer, or downgrade **S1–S4** from ADR-0048.
- **S5** (OWASP ZAP) remains **advisory** per ADR-0048.

**Related:** [ADR-0066](./0066-local-docker-compose-topology.md), [ADR-0048](./0048-ci-security-gates.md).

**OPEN (separate decisions):**

- Playwright/Cypress blocking vs advisory
- Deptrac / PHPStan (or equivalent static analysis) in CI
- Stripe test doubles / webhook simulation strategy for PHPUnit
- Trivy (or other) container image scanning
- Audit severity thresholds and exception process (ADR-0048)
- CI env secrets injection, compose file path, job timeouts, caching strategy
- Wiring CI to **test GHCR-bound images** per [ADR-0069](./0069-docker-images-ghcr-compose-layout.md)
- Whether CI runs a **Messenger worker** (`messenger:consume`) as a sidecar for async integration tests
- Nightly vs PR-only full stack parity

**Trade-offs:**

| Topic | Implication |
| --- | --- |
| Full Compose every PR | Slower CI; highest fidelity vs local dev |
| Real brokers in CI | Catches transport misconfig early |
| Fast unit suite | Requires clear test suite taxonomy (unit vs integration) |