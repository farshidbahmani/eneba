# PDP OpenAPI schema composition (`ProductDetail` / `ProductDetailResponse`)

**Status:** accepted (2026-11-25)  
**Phase:** 6 Specifications

**Context:** PDP shape ADR-0123; metadata ADR-0124; `ProductOffer` ADR-0126; shared components ADR-0087; facet types ADR-0145.

**Decision — pattern:** **PS-3** — nested **product** + **`offers`** at the response root.

**Route:** **`GET /api/v1/products/{productId}`** — response schema authored in **`docs/api/v1/discovery.yaml`**; shared types in **`_components.yaml`**.

---

## `ProductDetail` (`_components.yaml`)

Reusable schema: **canonical product** fields **only** (no seller pricing).

**Required (MVP):**

| Field | Notes |
| --- | --- |
| **`productId`** | **`$ref: UuidV4`** — matches path `{productId}` (ADR-0152) |
| **`title`** | |
| **`platform`** | **`$ref: Platform`** |
| **`region`** | **`$ref: Region`** |
| **`genre`** | **`$ref: Genre`** |
| **`description`** | |
| **`thumbnailUrl`** | ADR-0015 |
| **`fullCoverUrl`** | ADR-0015 / ADR-0074 |
| **`releaseDate`** | `format: date` — ADR-0144 |
| **`publisher`** | |

**Optional:**

| Field | Notes |
| --- | --- |
| **`developer`** | Omit when absent |

**Excluded:** **`listingPriceCents`**, offer/seller fields (ADR-0124).

## `ProductDetailResponse` (`_components.yaml`)

**Exactly two** top-level properties:

| Property | Type |
| --- | --- |
| **`product`** | **`$ref: ProductDetail`** |
| **`offers`** | **array** of **`$ref: ProductOffer`** |

No additional top-level keys in MVP.

## Rules

- **Separate** product metadata from **seller-specific** offer data.
- **`offers`** sorted **`priceCents` ascending** (ADR-0123, ADR-0018).
- Reuse **`ProductOffer`** (ADR-0126) and facet enums (ADR-0140, ADR-0145).

**Related:** [ADR-0123](./0123-pdp-response-shape.md), [ADR-0124](./0124-pdp-product-metadata-fields.md), [ADR-0126](./0126-product-offer-schema.md).