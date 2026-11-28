# OpenAPI pass 5 — Meta health module

**Status:** accepted (2026-11-26)  
**Phase:** 6 Specifications

**Context:** Health ADR-0073; meta module ADR-0104; operationIds ADR-0121 (**H-1**); pass 4 ADR-0195.

**Decision — pattern:** **AE-6e** — author **`docs/api/v1/meta.yaml`** health operations and **`HealthStatusResponse`** in **`_components.yaml`**.

---

## Artifacts

| Path | Role |
| --- | --- |
| [`docs/api/v1/meta.yaml`](../api/v1/meta.yaml) | `meta_health_live_get`, `meta_health_ready_get` |
| [`docs/api/v1/_components.yaml`](../api/v1/_components.yaml) | **`HealthStatusResponse`** `{ status: ok }` |
| [`docs/api/openapi.root.yaml`](../api/openapi.root.yaml) | Health path composition |

## Contract

| `operationId` | Path | Success | Failure |
| --- | --- | --- | --- |
| `meta_health_live_get` | `GET /api/v1/health/live` | **200** + minimal JSON | *(none documented — process down)* |
| `meta_health_ready_get` | `GET /api/v1/health/ready` | **200** + **`{ status: ok }`** | **503** `application/problem+json` |

- **No auth**, **no CSRF** (ADR-0073).
- **No** dependency names or connection details in success bodies.
- Nginx production exposure (**live** public, **ready** internal) — operational ADR-0073; not repeated in OpenAPI.

**Stubs unchanged:** `catalog.yaml`, `inventory.yaml` (no public HTTP).

**Related:** [ADR-0104](./0104-health-openapi-meta-module.md), [ADR-0121](./0121-health-operation-ids.md), [ADR-0073](./0073-health-endpoints-live-ready.md).