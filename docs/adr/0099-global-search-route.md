# Global product search route

**Status:** accepted (2026-11-25)  
**Phase:** 6 Specifications

**Context:** Search behavior ADR-0012; store listing ADR-0098; ProductCard ADR-0096; pagination ADR-0097; F-SEARCH.

**Decision — pattern:** **Q-A**

**Route:** **`GET /api/v1/search/products?q=`** — dedicated **global** product search.

---

## Separation of responsibilities

| Endpoint | Role |
| --- | --- |
| **`GET /api/v1/products`** | Store catalog **browse**, **filter**, **sort** (ADR-0098, ADR-0011) — **no** required `q` |
| **`GET /api/v1/search/products`** | Global search via **pg_trgm** (ADR-0012); partial / typo-tolerant matching |

**Requirements:**

- Search must be callable **independently** of the store browse page (F-SEARCH).
- Response items: shared **`ProductCard`** (ADR-0096); listing eligibility — [ADR-0169](./0169-catalog-listing-eligibility.md).
- Response envelope: shared pagination (**ADR-0097**).
- **Do not** overload **`GET /products`** with a required **`q`** parameter.

**Suggested `operationId`:** `discovery_products_search` (ADR-0091 domain verb **`search`**).

**Query parameters:** [ADR-0118](./0118-search-query-parameters.md).

**Result ordering:** [ADR-0154](./0154-search-results-ordering.md), [ADR-0178](./0178-search-optional-sort.md) — optional **`sort`** (**SS-3**).

**Catalog filters on search:** **SF-2** — [ADR-0177](./0177-search-catalog-filters.md) (facet + price; same rules as store listing).

**No matches:** **200** empty page — [ADR-0176](./0176-discovery-empty-filter-results.md) (**FM-1**, **SM-1**).

**Related:** [ADR-0012](./0012-product-search-pg-trgm.md), [ADR-0098](./0098-store-products-list-route.md).