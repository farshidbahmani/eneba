# Store catalog filters and sorting (MVP)

**Status:** accepted (2026-11-25)

**Context:** F-STORE requires filters (e.g. platform, region, price), sort order, and name search on the catalog. Product facets live on Product; price lives on Offers (ADR-0003).

**Decision — in scope on main store listing:**

| ID | Capability |
| --- | --- |
| F1 | **Platform** — multi-select on product.platform |
| F2 | **Region** — multi-select on product.region |
| F3 | **Genre / category** — multi-select on product category |
| F4 | **Price range** — min and max in EUR (minor units), derived from offers (see below) |
| S1 | **Price** — ascending or descending (using derived price) |
| S2 | **Name** — A→Z by product title |

**Out of scope on main store listing:**

| ID | Capability | Notes |
| --- | --- | --- |
| S3 | Best sellers / popularity sort | **OUT** for catalog |
| — | Best sellers **homepage block** | **IN** (ADR-0010); may use separate backend popularity/sales metric |

**Product list price (for F4 and S1):**

For each **product**, consider **relevant offers** = offers that are **eligible to be sold** in the listing context (stock > 0 and seller/offer active per domain rules; exact eligibility **OPEN** in inventory).

Define:

- **`listingPriceCents`** = minimum `priceCents` among relevant offers for that product.
- If a product has **no** relevant offers, it **does not appear** in store listing or global search — [ADR-0169](./0169-catalog-listing-eligibility.md) (**LC-1**).

**F4 (price range filter):**

- Price filter **PF-1**: independent optional **min** / **max** — [ADR-0173](./0173-store-price-filter-bounds.md).
- Bounds are in EUR minor units; server validates.

**S1 (price sort):**

- Sort products by `listingPriceCents` asc or desc.
- Tie-breaker: **`productId` ascending** — [ADR-0151](./0151-store-listing-sort-default-and-stability.md).

**F1–F3:**

- Product must match **all** selected values within each facet dimension (AND across facets: platform AND region AND genre).
- Within one facet, multiple selections = OR (e.g. Steam OR PlayStation).

**Pagination:**

- **OPEN** (required for store; recommend cursor or page/size in API design phase).

**Trade-offs:**

| Topic | Implication |
| --- | --- |
| Min-offer price vs chosen offer on PDP | Listing shows cheapest eligible offer; product page still shows all offers |
| Price changes | Listing price changes when cheapest offer price/stock changes; cart re-validates at checkout |
| Homepage “deals” | Independent rules; may reference same `listingPriceCents` or struck-through reference price **OPEN** |
| Indexing | Query layer needs efficient min-price per product (SQL aggregate or maintained column — **OPEN** in DB design) |