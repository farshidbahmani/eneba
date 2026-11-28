# Health endpoints OpenAPI module (`meta.yaml`)

**Status:** accepted (2026-11-25)  
**Phase:** 6 Specifications

**Context:** Health semantics ADR-0073; exposure H-C; modular OpenAPI ADR-0083; shared components ADR-0087.

**Decision — pattern:** **M1** — separate **`docs/api/v1/meta.yaml`**, **outside** bounded-context modules.

---

## Operations (documented in `meta.yaml`)

| Method | Path |
| --- | --- |
| **GET** | `/api/v1/health/live` |
| **GET** | `/api/v1/health/ready` |

**Classification:** **Cross-cutting infrastructure** — **not** Identity, Discovery, Order, etc.

**Semantics:** ADR-0073 unchanged:

- **`live`** — process liveness only (no dependency checks).
- **`ready`** — PostgreSQL, Redis, RabbitMQ.

**OpenAPI:**

- Reference shared schemas from **`_components.yaml`** — [ADR-0196](./0196-openapi-pass5-meta-health-authoring.md).
- Included in root composition and Redocly bundle (ADR-0190).

**Do not** relocate health paths into a commerce bounded-context module.

**operationIds:** [ADR-0121](./0121-health-operation-ids.md).
- Whether `meta.yaml` also holds other non-context ops later (e.g. OpenAPI `info` only in bundler shell)

**Related:** [ADR-0073](./0073-health-endpoints-live-ready.md), [ADR-0089](./0089-api-contract-readme-index.md).