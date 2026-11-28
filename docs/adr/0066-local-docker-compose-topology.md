# Local development Docker Compose topology

**Status:** accepted (2026-11-25)  
**Phase:** 5 Infrastructure

**Context:** Same-origin SPA + API (ADR-0040, ADR-0060); secrets via env (ADR-0047); rate limiting scope ADR-0037 (**numeric limits OPEN**); CQRS Messenger sync default ADR-0052; assignment local dev deliverable.

**Repository layout:** `infra/` Compose paths — [ADR-0077](./0077-repository-layout-infra-backend-frontend.md).

**Decision — base pattern:** **Option A** — backend and data services in Docker Compose; **React/Vite on the host** via `npm run dev`. **No Node container.**

**Decision — Compose services (MVP local):**

| # | Service | Role |
| --- | --- | --- |
| 1 | **PostgreSQL** | Primary database (ADR-0001) |
| 2 | **PHP-FPM** | Symfony application runtime |
| 3 | **Nginx** | Reverse proxy: static SPA **production build** when used; `/api` → PHP-FPM |
| 4 | **Mailpit** | Capture SMTP for password-reset and other dev email (ADR-0013, ADR-0042) |
| 5 | **Redis** | Available for rate limiting, caching, and **explicitly approved** temporary storage use cases |
| 6 | **RabbitMQ** | Message broker; Symfony Messenger transport for **selective** async workloads |

**Decision — frontend (dev):**

- Vite dev server runs **on the host**, not in Compose.
- **Same-origin development routing** preserved: Vite **proxies** API (and CSRF/session cookie paths as needed) through **Nginx** so browser origin stays consistent with ADR-0040/0043 intent in local dev.
- Nginx remains the **canonical** entry for “production-like” static `dist/` serving when not using Vite HMR.

**Decision — local URL:**

- **`http://localhost` only** for local development.
- Stripe webhooks locally: Stripe CLI on host → Nginx — [ADR-0075](./0075-local-stripe-webhooks-stripe-cli.md).
- **Dev TLS OUT** for now (prod HTTPS/HSTS per ADR-0045 remains separate).

**Decision — Redis:**

- Redis is **included from day one** in local Compose so rate limiters, cache, and approved ephemeral storage can target a real broker in dev.
- **Does not** resolve ADR-0037 numeric thresholds, 429 schema, or production multi-instance policy — those stay **OPEN**.

**Decision — RabbitMQ and Messenger (constraints):**

- RabbitMQ is **included from day one** and wired as a Symfony Messenger **async transport** option.
- **ADR-0052 unchanged:** CQRS **command/query handlers remain synchronous by default** in the MVP.
- **Do not** bulk-convert existing handlers to async.
- RabbitMQ may be used **only** for **explicitly approved** background workloads, e.g.:
  - asynchronous **email delivery** (password reset, notifications), and
  - **background maintenance** jobs (e.g. guest cart cleanup, reservation expiry) **once** those jobs are separately decided — **scheduler/trigger mechanism remains OPEN** (ADR-0065, ADR-0029).
- **Forbidden without a new ADR:** moving **checkout**, **inventory reservation**, **payment confirmation**, or **fulfillment** onto async processing.

**Decision — configuration and secrets:**

- Redis and RabbitMQ **URLs, credentials, and vhost** via **environment variables** — **never** committed to source control (ADR-0047).
- Extend `.env.example` with placeholders when implementation starts; exact variable names **OPEN** until infra implementation ADR/compose file lands.

**Decision — operability (local Compose):**

- **Health checks** on stateful/broker services (Postgres, Redis, RabbitMQ) and application readiness where practical.
- **Named volumes** for Postgres, Redis, and RabbitMQ data where persistence is appropriate.
- **Startup ordering:** PHP-FPM / Nginx depend on healthy Postgres; brokers available before workers consume (exact `depends_on` / healthcheck definitions **OPEN** at implementation).

**Related:**

- [ADR-0052](./0052-cqrs-messenger-sync.md) — sync handler default
- [ADR-0037](./0037-rate-limiting-scope.md) — limit scope (numbers OPEN)
- [ADR-0047](./0047-secrets-management.md) — env secrets

**OPEN:**

- Published host ports and internal service DNS names
- Official image tags / pinned versions
- Nginx server blocks (`/api/v1`, webhook route, static root, Vite upstream in dev)
- Vite `server.proxy` exact paths and cookie/header forwarding rules
- Symfony `MESSENGER_TRANSPORT_DSN` / Redis DSN naming
- Which message types are routed async in MVP (beyond principle: email + approved maintenance)
- Separate worker container vs `messenger:consume` on host for local dev
- Mailpit SMTP/UI ports and Symfony Mailer DSN for dev
- Staging parity details

**Related:** Production single-VPS deploy — [ADR-0068](./0068-production-vps-compose-deployment.md).

**Trade-offs:**

| Topic | Implication |
| --- | --- |
| Host Vite | Best HMR; requires documented proxy alignment with Nginx |
| Redis+Rabbit early | Closer to prod; more moving parts for interns |
| Sync commerce path | Keeps checkout/pay/fulfill debuggable and transactional per Phase 4 |