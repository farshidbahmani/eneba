# Redis for Symfony sessions and application cache

**Status:** accepted (2026-11-25)  
**Phase:** 5 Infrastructure

**Context:** Stateful sessions ADR-0040, ADR-0049; rate limiting scope ADR-0037 (**numeric limits OPEN**); Redis in Compose ADR-0066; single VPS ADR-0068.

**Decision — storage (Option R1):**

| Concern | Backend |
| --- | --- |
| **Symfony sessions** | **Redis** (`RedisSessionHandler` or equivalent Symfony integration) |
| **Framework application cache** | **Redis** (app cache pool) |

**Decision — Redis topology (MVP):**

- **One Redis instance** and **one DSN** acceptable for MVP.
- **Shared use** with **rate limiting** when implemented (ADR-0037).
- **Logical separation** required via **distinct key prefixes / namespaces** for:
  - sessions
  - framework cache
  - rate-limit data
- Configure **appropriate TTLs** per pool; **avoid key collisions** and **cross-pool invalidation** (flush scope, prefix discipline).

**Decision — lifecycle:**

- Redis data MUST **persist independently** of PHP-FPM container lifecycle (persistent volume ADR-0066/0068).
- **Do not** store sessions or framework app cache on the **PHP container filesystem**.

**Not decided here (remain OPEN):**

- Messenger **failure transport** backend
- Doctrine **query / result** cache
- **HTTP** cache (reverse proxy or Symfony HttpCache)

**Related:** [ADR-0037](./0037-rate-limiting-scope.md), [ADR-0040](./0040-stateful-session-authentication.md), [ADR-0066](./0066-local-docker-compose-topology.md).

**OPEN:**

- Exact Redis DSN env var name(s); database index per prefix vs single DB
- Session TTL alignment with ADR-0049 idle/absolute timeouts
- Cache pool names and warmup strategy
- Redis persistence mode (AOF/RDB) for demo VPS
- Failover / eviction policy under memory pressure
- Local dev/CI parity if any pool differs from production

**Trade-offs:**

| Topic | Implication |
| --- | --- |
| Single DSN + prefixes | Simpler ops; requires strict naming discipline |
| Redis sessions | Survives FPM redeploy without sticky sessions |
| Shared with rate limits | One broker to operate; isolate prefixes to prevent flush accidents |