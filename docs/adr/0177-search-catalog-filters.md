# Search catalog filters (`GET /search/products`)

**Status:** accepted (2026-11-25)  
**Phase:** 6 Specifications

**Context:** Search route ADR-0099; store listing params ADR-0117; pg_trgm ADR-0012; search ordering ADR-0154; multi-value encoding ADR-0131; filter validation ADR-0132.

**Decision — pattern:** **SF-2** — **`GET /api/v1/search/products`** accepts the **same catalog facet and price filters** as **`GET /api/v1/products`**, in addition to required **`q`** and pagination.

---

## Query parameters

| Parameter | Rule |
| --- | --- |
| **`q`** | **Required** — ADR-0133, ADR-0134 |
| **`platform`**, **`region`**, **`genre`** | Optional multi-select — same enums and encoding as store (**ADR-0117**, **ADR-0131**, **ADR-0140**) |
| **`minPriceCents`**, **`maxPriceCents`** | Optional — **ADR-0173**, **ADR-0174**; **`listingPriceCents`** basis |
| **`sort`** | Optional — **SS-3** [ADR-0178](./0178-search-optional-sort.md) |
| **`limit`**, **`offset`** | Pagination — **ADR-0097**, **ADR-0137** |

## Semantics

- Evaluate **name match** first (pg_trgm per **ADR-0012**), then apply **the same filter predicates** as the store listing on the matched eligible products (**ADR-0169**).
- Filters combine **AND** across dimensions and **OR** within a dimension (**ADR-0131**), identical to **`GET /products`**.
- Invalid filter/price values → **422**, no partial apply (**ADR-0132**); scope includes this endpoint for the parameters above.

**Related:** [ADR-0118](./0118-search-query-parameters.md), [ADR-0099](./0099-global-search-route.md), [ADR-0117](./0117-store-listing-query-parameters.md), [ADR-0178](./0178-search-optional-sort.md).