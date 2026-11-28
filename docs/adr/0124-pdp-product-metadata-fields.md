# PDP product metadata fields (pass 1)

**Status:** accepted (2026-11-25)  
**Phase:** 6 Specifications

**Context:** PDP shape ADR-0123; product metadata ADR-0018; images ADR-0015.

**Decision — pattern:** **PD-F** — adopt ADR-0018 metadata list **exactly** for pass 1 OpenAPI.

**Schema:** fields below live on shared **`ProductDetail`** inside **`ProductDetailResponse.product`** — [ADR-0146](./0146-pdp-openapi-schema-composition.md).

---

## Required (`ProductDetail`)

| Field | Notes |
| --- | --- |
| **`productId`** | **UuidV4** (ADR-0107) |
| **`title`** | |
| **`platform`** | **`$ref: Platform`** (ADR-0145) |
| **`region`** | **`$ref: Region`** (ADR-0145) |
| **`genre`** | **`$ref: Genre`** (ADR-0145) |
| **`description`** | Long description |
| **`fullCoverUrl`** | ADR-0015 / ADR-0074 |
| **`releaseDate`** | `YYYY-MM-DD` (`format: date`) — [ADR-0144](./0144-pdp-release-date-format.md) |
| **`publisher`** | |

## Optional

| Field | Notes |
| --- | --- |
| **`developer`** | Nullable / omitted when absent in seed |

## Also on `ProductDetail` (ADR-0123 / ADR-0146)

- **`thumbnailUrl`** — media contract (ADR-0015)

**`ProductDetailResponse.offers`:** authoritative **pricing**; **no** product-level **`listingPriceCents`**

## Excluded (MVP)

- System requirements — **OUT** (ADR-0018)
- PEGI / age rating — **OUT** (ADR-0018)

## Rules

- **Do not** add **`listingPriceCents`** on product root — prices only on **offers**.
- **Do not** defer **releaseDate** or **publisher**.

**Offer inclusion:** ADR-0147 (**UO-3**).

**Related:** [ADR-0123](./0123-pdp-response-shape.md), [ADR-0018](./0018-product-detail-page.md), [ADR-0145](./0145-pdp-facet-field-types.md), [ADR-0146](./0146-pdp-openapi-schema-composition.md).