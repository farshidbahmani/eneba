# Store listing sort default and stable ordering

**Status:** accepted (2026-11-25)  
**Phase:** 6 Specifications

**Context:** Sort enum ADR-0150; listing params ADR-0117; pagination ADR-0056, ADR-0097; validation ADR-0132.

**Decision — pattern:** **SD-1** — default **`name_asc`** when **`sort`** is omitted.

---

## `sort` query parameter

| Case | Behavior |
| --- | --- |
| **Omitted** | Apply **`name_asc`** |
| **Provided** | Must be a valid **`ProductListSort`** value (ADR-0150) |
| **Empty or unsupported** when provided | **HTTP 422** — **`/problems/discovery/invalid-filter`** (ADR-0132, ADR-0139) |

**OpenAPI:** **`sort`** remains **optional** on **`GET /api/v1/products`**.

## Stable pagination

- Primary ordering per selected (or default) **`sort`** mode.
- When primary keys **tie**, secondary sort **`productId` ascending** (deterministic unique key per ADR-0056).
- **Same** ordering on **every page** for identical filter/query context.

**Related:** [ADR-0150](./0150-product-list-sort-enum.md), [ADR-0117](./0117-store-listing-query-parameters.md), [ADR-0056](./0056-api-pagination.md).