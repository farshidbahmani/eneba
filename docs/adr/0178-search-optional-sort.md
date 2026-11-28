# Search optional `sort` (`GET /search/products`)

**Status:** accepted (2026-11-25)  
**Phase:** 6 Specifications

**Context:** Search ordering ADR-0154; store sort ADR-0150, ADR-0151; search filters ADR-0177; validation ADR-0132.

**Decision — pattern:** **SS-3** — optional **`sort`** on search; **replaces** relevance when **provided**; **SR-1** when **omitted**.

**Endpoint:** **`GET /api/v1/search/products`**

---

## `sort` query parameter

| Case | Ordering |
| --- | --- |
| **`sort` omitted** | **SR-1** — relevance descending, then **`productId` ascending** ([ADR-0154](./0154-search-results-ordering.md)) |
| **`sort` provided** | **`ProductListSort`** primary order ([ADR-0150](./0150-product-list-sort-enum.md)); **`productId` ascending** tie-break ([ADR-0151](./0151-store-listing-sort-default-and-stability.md)) |
| Invalid **`sort`** when provided | **422** — `/problems/discovery/invalid-filter` ([ADR-0132](./0132-store-listing-query-validation.md)) |

## Rules

- **Do not** default omitted **`sort`** to **`name_asc`** on search (that default is **store listing only** — ADR-0151).
- When client chooses **`price_asc`**, **`price_desc`**, or **`name_asc`**, **ignore** pg_trgm **relevance** for ordering (filters and **`q`** still define the result **set**).
- Paginated pages stay **deterministic** for the same **`q`**, filters, and **`sort`** context (ADR-0056).

**Related:** [ADR-0154](./0154-search-results-ordering.md), [ADR-0177](./0177-search-catalog-filters.md), [ADR-0118](./0118-search-query-parameters.md).