# PDP when no purchasable offers

**Status:** accepted (2026-11-25)  
**Phase:** 6 Specifications

**Context:** PDP shape ADR-0146; offer inclusion ADR-0147; listing eligibility ADR-0169; product route ADR-0098.

**Decision — pattern:** **PD-200** — **`GET /api/v1/products/{productId}`** returns **200** even when the product has **no listing-eligible** offers.

---

## Behavior

| Case | HTTP | Body |
| --- | ---: | --- |
| **Malformed** `productId` | **422** | **`/problems/validation/invalid-uuid`** (ADR-0171 **PM-1**) |
| **Unknown** `productId` (well-formed, not in catalog) | **404** | Problem |
| **Known** product, **no** active **`in_stock`** / **`out_of_stock`** offers to show | **200** | **`ProductDetailResponse`** with **`offers: []`** |
| **Known** product, only **`out_of_stock`** (and/or empty after ADR-0147 filter) | **200** | **`offers`** per **UO-3** (may be non-empty **`out_of_stock`** or **`[]`**) |

## Rules

- **Do not** use **404** merely because the product is **excluded** from store listing/search (**LC-1**, ADR-0169).
- **No** synthetic **`listingPriceCents`** on PDP product root (ADR-0146).
- Buyer may use PDP for **metadata** and **offer comparison** when offers exist; **purchase** only for **`in_stock`** offers (ADR-0147).

**Related:** [ADR-0169](./0169-catalog-listing-eligibility.md), [ADR-0147](./0147-pdp-offer-inclusion-policy.md), [ADR-0123](./0123-pdp-response-shape.md), [ADR-0171](./0171-uuid-path-validation-vs-not-found.md).