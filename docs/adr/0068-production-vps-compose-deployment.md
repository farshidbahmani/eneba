# Production deployment: single VPS Docker Compose

**Status:** accepted (2026-11-25)  
**Phase:** 5 Infrastructure

**Context:** Same-origin SPA + API ADR-0040, ADR-0060; local/CI topology ADR-0066; secrets ADR-0047; HSTS prod-only ADR-0045; Messenger constraints ADR-0066, ADR-0052.

**Decision — target model:** **P1 — Single VPS / VM** running **Docker Compose**. **Managed PostgreSQL is NOT required** for MVP; **containerized PostgreSQL is acceptable** for the demo.

**Decision — public surface:**

- **One public HTTPS domain** (same-origin architecture).
- Nginx serves **built React `dist/`** (static assets).
- Nginx **proxies** `/api` (incl. `/api/v1` and webhook route per ADR-0060/0061) to **Symfony PHP-FPM**.
- **Expose only** required **HTTP/HTTPS** ports to the internet.

**Decision — services (containerized on VPS):**

| Service | Production role |
| --- | --- |
| **PostgreSQL** | Primary DB; **persistent volume** |
| **PHP-FPM** | Symfony application |
| **Nginx** | TLS termination (mechanism **OPEN**), static SPA, API reverse proxy |
| **Redis** | Rate limiting, caching, approved ephemeral use (ADR-0066) |
| **RabbitMQ** | Messenger async transport (selective workloads ADR-0066) |
| **Symfony Messenger worker(s)** | **Separate container process(es)** consuming approved async queues |

**Decision — not in production:**

- **Vite dev server** — **never** in production; frontend is **build-time only** (`npm run build` → `dist/` baked into deploy artifact or volume mount).
- **Mailpit** — **dev/CI only** (ADR-0066); not part of production stack unless explicitly reopened.

**Decision — network isolation:**

- **PostgreSQL, Redis, RabbitMQ, and PHP-FPM** MUST **not** be **publicly exposed** (internal Compose network only).
- Only Nginx (or an approved edge proxy **OPEN**) receives public traffic.

**Decision — email (production):**

- **Symfony Mailer** + **`MAILER_DSN`** — [ADR-0079](./0079-production-mailer-dsn.md) (not Mailpit; no host Postfix).

**Decision — persistence:**

- Database and other stateful service data use **Docker volumes** on the VPS.
- Backup **restore**, retention, encryption — **OPEN** ([ADR-0081](./0081-production-postgres-backups.md) covers daily automated dumps).

**Decision — secrets:**

- Production secrets injected via **server environment / deployment configuration** (ADR-0047).
- **Never** commit secrets to Git or **bake** them into images.

**Decision — workers:**

- Messenger workers run as **separate containers** (not only manual one-off `docker exec`).
- **Restart policy, supervision, scaling, deploy rollout** for workers — **OPEN**.

**Decision — principles:**

- **Reproducible** Compose-based deploy aligned with local/CI stack (ADR-0066, ADR-0067).
- **Minimal operational complexity** for assignment MVP.

**Related:** [ADR-0066](./0066-local-docker-compose-topology.md), [ADR-0069](./0069-docker-images-ghcr-compose-layout.md), [ADR-0047](./0047-secrets-management.md), [ADR-0045](./0045-http-security-headers.md).

**OPEN:**

- Cloudflare or other CDN/reverse proxy in front of Nginx
- TLS details beyond [ADR-0072](./0072-production-tls-certbot-host.md) (domain, www, mount paths)
- Compose override details beyond ADR-0069 (env file conventions on VPS)
- Single vs multiple worker containers; queue names
- Health checks and deploy orchestration (`docker compose up` vs external tool)
- Staging environment parity
- Log aggregation and monitoring

**Trade-offs:**

| Topic | Implication |
| --- | --- |
| Containerized Postgres on VPS | Simple demo; operator owns backups until policy decided |
| Same Compose mental model | Easier onboarding; VPS resource limits matter |
| HTTPS on one domain | Matches session cookie model; no split-frontend CORS |