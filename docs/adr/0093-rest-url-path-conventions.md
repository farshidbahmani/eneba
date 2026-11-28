# REST URL path conventions (`/api/v1`)

**Status:** accepted (2026-11-25)  
**Phase:** 6 Specifications

**Context:** `/api/v1` prefix ADR-0060; `operationId` independence ADR-0088/0092; checkout flow ADR-0024.

**Decision — pattern:** **U1** — **plural kebab-case** resource paths.

---

## Requirements

- All application API routes **MUST** use the **`/api/v1`** prefix (ADR-0060).
- **Collection** resources: **plural** nouns, e.g. `/api/v1/products`, `/api/v1/orders`.
- **Individual** resources: e.g. `/api/v1/products/{productId}`.
- **Multi-word** segments: **kebab-case** (e.g. `/api/v1/homepage-blocks` — exact segments **OPEN** in modules).
- **Path parameters** for externally addressable ids: **UUID v4** ([ADR-0107](./0107-public-api-uuid-v4-ids.md)).
- Parameter **names**: **camelCase**, e.g. `{productId}`, `{orderId}` — used consistently.
- **No trailing slashes** on paths.
- **Do not** use bounded-context names as mandatory URL prefixes (e.g. no `/api/v1/discovery/products` required pattern); context ownership stays internal.
- **`operationId`s** remain **independent** of URL paths (ADR-0088).

**OPEN:**

- **Nested** vs **flat** routes (e.g. `/orders/{orderId}/lines` vs separate resources)
- **Checkout** paths — [ADR-0094](./0094-checkout-url-paths.md) (`POST /checkout/reviews`, `.../commit`); Payment PI URL **OPEN**
- Non-UUID public identifiers (if any) — **OPEN**
- Health routes placement (`/api/v1/health/live` — ADR-0073)

**Related:** [ADR-0060](./0060-api-v1-prefix.md), [ADR-0092](./0092-openapi-operation-resource-nouns.md).

**Trade-offs:**

| Topic | Implication |
| --- | --- |
| Plural collections | Aligns with common REST docs and U1 examples |
| UUID params | Matches review ids, orders, etc. where ADRs specify UUID |
| No context prefix | Cleaner public API; module ownership in OpenAPI file only |
| Kebab-case paths | Consistent with many HTTP APIs; camelCase only for params |