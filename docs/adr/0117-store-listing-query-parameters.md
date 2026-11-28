# Store listing query parameters (`GET /products`)

**Status:** accepted (2026-11-25)  
**Phase:** 6 Specifications

**Context:** Store filters ADR-0011; listing route ADR-0098; pagination ADR-0097; ProductCard price ADR-0096.

**Decision — pattern:** **F-A** — compact filter names + single **`sort`** enum.

---

## Query parameters

| Parameter | Purpose |
| --- | --- |
| **`platform`** | Multi-select — values from shared **`Platform`** enum (ADR-0140) |
| **`region`** | Multi-select — values from shared **`Region`** enum (ADR-0140) |
| **`genre`** | Multi-select — values from shared **`Genre`** enum (ADR-0140) |
| **`minPriceCents`** | Optional **`MoneyCents`** (F4) — [ADR-0173](./0173-store-price-filter-bounds.md), [ADR-0174](./0174-store-price-filter-openapi-types.md) |
| **`maxPriceCents`** | Optional **`MoneyCents`** (F4) — [ADR-0173](./0173-store-price-filter-bounds.md), [ADR-0174](./0174-store-price-filter-openapi-types.md) |
| **`sort`** | Optional **`$ref: ProductListSort`**; default **`name_asc`** when omitted (ADR-0151) |
| **`limit`** | Pagination (ADR-0097) |
| **`offset`** | Pagination (ADR-0097) |

## Rules

- Same names in **OpenAPI** and **implementation**.
- Price filter and **`sort`** price modes use **`listingPriceCents`** basis (ADR-0011, ADR-0096).
- **No** best-seller / popularity **sort** on main catalog listing (S3 **OUT** — ADR-0011).
**Multi-value encoding:** repeated params — [ADR-0131](./0131-multi-value-filter-query-encoding.md).

**Invalid values:** **422**, no partial apply — [ADR-0132](./0132-store-listing-query-validation.md).

**Search:** same filter and **`sort`** params on **`GET /api/v1/search/products`** — [ADR-0177](./0177-search-catalog-filters.md), [ADR-0178](./0178-search-optional-sort.md) (different default when **`sort`** omitted).

**Related:** [ADR-0098](./0098-store-products-list-route.md), [ADR-0011](./0011-store-filters-and-sorting.md), [ADR-0150](./0150-product-list-sort-enum.md).