# Store listing price query params — OpenAPI typing

**Status:** accepted (2026-11-25)  
**Phase:** 6 Specifications

**Context:** Price bounds ADR-0173; `MoneyCents` ADR-0115; listing params ADR-0117; OpenAPI ADR-0083.

**Decision — pattern:** **PW-2** — **`$ref: MoneyCents`** on price filter query parameters.

---

## OpenAPI (`discovery.yaml`)

For **`GET /api/v1/products`**:

| Parameter | Schema |
| --- | --- |
| **`minPriceCents`** | **`$ref`** to shared **`MoneyCents`** (optional) |
| **`maxPriceCents`** | **`$ref`** to shared **`MoneyCents`** (optional) |

## Rules

- Wire values are **integer** EUR cents (ADR-0114, ADR-0115).
- Semantics unchanged — [ADR-0173](./0173-store-price-filter-bounds.md) (**PF-1**).
- Symfony validation **MUST** match **`MoneyCents`** constraints (**MC-1**).

**Related:** [ADR-0117](./0117-store-listing-query-parameters.md), [ADR-0173](./0173-store-price-filter-bounds.md), [ADR-0115](./0115-money-cents-schema.md).