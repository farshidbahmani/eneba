# Health endpoints: liveness and readiness

**Status:** accepted (2026-11-25)  
**Phase:** 5 Infrastructure

**Context:** Application API prefix ADR-0060; post-deploy verification ADR-0070; PostgreSQL, Redis, RabbitMQ in stack ADR-0066/0068; Stripe test webhooks ADR-0007.

**Decision — model:** **H2** — separate **liveness** and **readiness** HTTP probes.

---

## Endpoints

| Endpoint | Purpose |
| --- | --- |
| `GET /api/v1/health/live` | **Liveness** — Symfony app process can respond |
| `GET /api/v1/health/ready` | **Readiness** — required dependencies healthy |

**Decision — `live`:**

- Confirms application process is **running** and able to **respond**.
- **Must not** depend on PostgreSQL, Redis, or RabbitMQ availability.
- **Production access:** **publicly accessible** over **HTTPS**.
- Response: **minimal liveness information only** — **no** PostgreSQL, Redis, RabbitMQ, dependency status, or other **infrastructure/diagnostic** details.

**Decision — `ready`:**

- Checks connectivity to **all required production dependencies:**
  - **PostgreSQL**
  - **Redis**
  - **RabbitMQ** (**IN** for MVP readiness)
- Returns **HTTP 200** only when **all** required dependencies are healthy.
- Otherwise returns a **non-2xx** status.

**Decision — `ready` access (production):**

- **`ready`** restricted to **localhost / internal VPS** access via **Nginx** — **not** publicly accessible on production.
- Post-deploy verification and deployment scripts on the VPS call **`ready` locally** (e.g. **`curl`** from the host or equivalent).

**Excluded from readiness:**

- **Stripe** — not part of readiness probe.
- **Mailpit** — not part of readiness probe (dev-only per ADR-0068).

---

## Security and response shape

- **No authentication** required for probes.
- Response body: **minimal JSON** — **no** credentials, connection strings, internal hostnames/ports, or unnecessary version/build metadata.
- Exact **JSON schema** and Symfony implementation (tags, checker classes) **OPEN**.

**Decision — usage:**

- **`ready`** — **post-deployment traffic-readiness** check (ADR-0070 step 6).
- **`live`** — **process / container liveness** monitoring (Docker `HEALTHCHECK`, orchestration **OPEN**).

**Decision — routing:**

- Exposed via same **Nginx → PHP-FPM** path as other `/api/v1` routes (ADR-0069).

---

## Related

- [ADR-0060](./0060-api-v1-prefix.md)
- [ADR-0070](./0070-production-migrations-and-deploy-order.md)

**Decision — exposure model:** **H-C** — public **`live`**; internal **`ready`** only (production).

**OPEN:**

- Optional **operator-IP allowlist** for `ready` (beyond localhost)
- **External uptime monitoring** integration (e.g. third-party polling `live` only)
- Nginx `allow`/`deny` rules and dev/CI parity for `ready` (ADR-0067)
- Rate limiting of health endpoints (ADR-0037)
- Whether readiness runs lightweight queries vs ping-only per dependency
- CI integration: call `ready` after Compose up (ADR-0067)
- Logging on failed readiness (verbosity, PII)
- Webhook route must remain independent of ready gate during partial outages **OPEN** (operational note only)

**Trade-offs:**

| Topic | Implication |
| --- | --- |
| Split live/ready | FPM can stay “alive” while not taking traffic if DB down |
| RabbitMQ in ready | Deploy fails fast if broker misconfigured |
| Unauthenticated | Must not leak infra detail in JSON |