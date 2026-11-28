# Discovery product lists — exact `total`

**Status:** accepted (2026-11-25)  
**Phase:** 6 Specifications

**Context:** Pagination envelope ADR-0097; `PaginatedMeta` ADR-0116; store listing ADR-0098; search ADR-0099; filters ADR-0117.

**Decision — pattern:** **PT-1** — **exact** `total` on Discovery **product** collection responses.

---

## Scope

Applies to:

- **`GET /api/v1/products`** (store listing)
- **`GET /api/v1/search/products`** (global search)

## Semantics

- **`total`** is the **exact** count of all matching products **after** applying the request’s filters or search criteria and **before** applying **`limit`** / **`offset`**.
- **Required** field in the flat envelope `{ items, total, limit, offset }` (ADR-0097, ADR-0116).

## Implementation

- Use an **equivalent exact count** query (e.g. `COUNT(*)` with the same predicates/joins as the item query).
- **Do not** return estimates, approximations, or **silently capped** totals.
- Count and item queries MUST share **identical** filter / search semantics.

## Scale

- MVP catalog size assumes exact counting is acceptable.
- If exact counts become a **measurable** performance problem, change **implementation or contract** only via a **new ADR** — do not drift behavior implicitly.

**Related:** [ADR-0097](./0097-pagination-envelope.md), [ADR-0116](./0116-paginated-meta-schema.md), [ADR-0138](./0138-orders-pagination-exact-total.md) (orders list).