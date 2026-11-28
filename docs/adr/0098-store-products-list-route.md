# Store catalog routes (`/products`)

**Status:** accepted (2026-11-25)  
**Phase:** 6 Specifications

**Context:** URL conventions ADR-0093; pagination ADR-0097; store filters ADR-0011; PDP ADR-0018; F-STORE.

**Decision — pattern:** **S-A**

---

## Routes

| Method | Path | Role |
| --- | --- | --- |
| **GET** | `/api/v1/products` | **Canonical** paginated **store catalog** listing (filters + sort via query — param names **OPEN**) |
| **GET** | `/api/v1/products/{productId}` | **Product detail** (PDP) |

**Constraints:**

- **Do not** add `/store` or `/catalog` context URL prefixes (ADR-0093).
- Listing response uses shared **pagination envelope** ADR-0097 (`items`, `total`, `limit`, `offset`).
- Listing items use **`ProductCard`** (ADR-0096); eligibility **LC-1** — [ADR-0169](./0169-catalog-listing-eligibility.md).

**Suggested `operationId`s (non-binding until OpenAPI authored):**

- `discovery_products_list` (collection)
- `discovery_product_get` (single)

**Query parameters:** [ADR-0117](./0117-store-listing-query-parameters.md); **`sort`** — [ADR-0150](./0150-product-list-sort-enum.md).

**No matches:** **200** empty page — [ADR-0176](./0176-discovery-empty-filter-results.md) (**FM-1**).

**OPEN:**

- Global search — [ADR-0099](./0099-global-search-route.md)

**Related:** [ADR-0097](./0097-pagination-envelope.md), [ADR-0011](./0011-store-filters-and-sorting.md).