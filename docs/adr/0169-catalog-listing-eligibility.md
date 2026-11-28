# Catalog listing and search eligibility

**Status:** accepted (2026-11-25)  
**Phase:** 6 Specifications

**Context:** Listing price ADR-0011; `ProductCard` ADR-0096; store route ADR-0098; search ADR-0099; PDP offers ADR-0147.

**Decision — pattern:** **LC-1** — **exclude** products with **no eligible offer** from **browse/search** collections.

---

## Eligible offer (listing context)

An offer counts toward listing/search when it is **active** and **`in_stock`** for catalog listing purposes (seller/offer active per domain rules; **not** PDP **`inactive`**).

## Endpoints

| Endpoint | Rule |
| --- | --- |
| **`GET /api/v1/products`** | Include product **only** if **≥ 1** eligible offer exists |
| **`GET /api/v1/search/products`** | Same rule after search match |

## `listingPriceCents`

- **Always** defined on returned **`ProductCard`** items as **min** `priceCents` among eligible offers (ADR-0011).
- **Do not** return cards with missing or synthetic prices for browse/search.

## PDP

- **`GET /api/v1/products/{productId}`** → **200** even without listing-eligible offers — [ADR-0170](./0170-pdp-without-purchasable-offers.md) (**PD-200**). Unknown id → **404**.

## Homepage / curated blocks

- Curated blocks (best sellers, deals) **may** apply separate curation rules (ADR-0017, ADR-0128); **default** listing eligibility still applies when building **`listingPriceCents`** on cards.

**Related:** [ADR-0011](./0011-store-filters-and-sorting.md), [ADR-0096](./0096-product-card-schema.md), [ADR-0099](./0099-global-search-route.md).