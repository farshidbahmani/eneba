# Health check `operationId` naming

**Status:** accepted (2026-11-25)  
**Phase:** 6 Specifications

**Context:** Health routes ADR-0073; `meta.yaml` ADR-0104; operationId rules ADR-0088, ADR-0091.

**Decision — pattern:** **H-1**

| operationId | HTTP |
| --- | --- |
| **`meta_health_live_get`** | `GET /api/v1/health/live` |
| **`meta_health_ready_get`** | `GET /api/v1/health/ready` |

**Rules:**

- Document in **`docs/api/v1/meta.yaml`** only (ADR-0104).
- Use prefix **`meta_`** (cross-cutting module, not a bounded context).
- **`health_`** resource segment; **`get`** action (ADR-0091).
- Semantics and exposure unchanged (ADR-0073).

**Related:** [ADR-0104](./0104-health-openapi-meta-module.md).