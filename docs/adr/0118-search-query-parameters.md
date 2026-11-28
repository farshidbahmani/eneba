# Global search query parameters

**Status:** accepted (2026-11-25)  
**Phase:** 6 Specifications

**Context:** Search route ADR-0099; pg_trgm ADR-0012; pagination ADR-0097; ProductCard ADR-0096; store filters ADR-0117.

**Decision — pattern:** **Q-A** (route); catalog filters — **SF-2** [ADR-0177](./0177-search-catalog-filters.md).

**Endpoint:** **`GET /api/v1/search/products`**

---

## Query parameters (MVP)

| Parameter | Rule |
| --- | --- |
| **`q`** | **Required** — search term; trim; **2–128** Unicode chars after trim — [ADR-0133](./0133-search-query-blank-validation.md), [ADR-0134](./0134-search-query-minimum-length.md) |
| **`platform`**, **`region`**, **`genre`** | Optional — same as store listing — [ADR-0177](./0177-search-catalog-filters.md) |
| **`minPriceCents`**, **`maxPriceCents`** | Optional — same as store listing — [ADR-0177](./0177-search-catalog-filters.md) |
| **`sort`** | Optional **`ProductListSort`** — omitted → relevance (**SR-1**); provided → replaces relevance — [ADR-0178](./0178-search-optional-sort.md) |
| **`limit`** | Pagination (ADR-0097); default **24** |
| **`offset`** | Pagination (ADR-0097) |

## Behavior

- **Name-focused** search (ADR-0012).
- **Partial match** and **typo tolerance** via PostgreSQL **`pg_trgm`** (ADR-0012).
- Response: **`ProductCard`** items + flat pagination envelope (ADR-0096, ADR-0097, ADR-0116).
- Trim **`q`**; missing or blank after trim → **422** — [ADR-0133](./0133-search-query-blank-validation.md).
- Length **< 2** or **> 128** after trim → **422** — [ADR-0134](./0134-search-query-minimum-length.md).
- Result order: **SR-1** when **`sort`** omitted; else **SS-3** — [ADR-0154](./0154-search-results-ordering.md), [ADR-0178](./0178-search-optional-sort.md).

**Related:** [ADR-0099](./0099-global-search-route.md), [ADR-0177](./0177-search-catalog-filters.md), [ADR-0178](./0178-search-optional-sort.md).