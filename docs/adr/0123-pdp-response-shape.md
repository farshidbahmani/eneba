# Product detail (PDP) response shape

**Status:** accepted (2026-11-25)  
**Phase:** 6 Specifications

**Context:** PDP route ADR-0098; cover images ADR-0015; offers ADR-0018; MoneyCents ADR-0115; ProductCard ADR-0096; F-PRODUCT.

**Decision — pattern:** **PDP-1** — single **`GET /api/v1/products/{productId}`** response with embedded **`offers`** array.

**OpenAPI schemas:** **`ProductDetailResponse`** with **`product: ProductDetail`** and **`offers: ProductOffer[]`** — [ADR-0146](./0146-pdp-openapi-schema-composition.md).

---

## Requirements

- **One response** carries product descriptive fields **and** all seller **offers** — **no** separate offers endpoint; **no** extra request to render PDP.
- **Wire shape:** top-level **`product`** + **`offers`** (ADR-0146); **`thumbnailUrl`** and **`fullCoverUrl`** on **`product`** (ADR-0015).
- **Each offer** (minimum):
  - **`offerId`** — public UUID v4 (ADR-0107)
  - **`sellerName`** (display)
  - **`priceCents`** — `$ref` **MoneyCents**
  - **Stock / availability signal** (exact enum or fields **OPEN**)
- Enough data for **multi-seller comparison** and **offer selection** for cart (F-PRODUCT).
- **Server-side sort:** offers by **`priceCents` ascending** by default (ADR-0018).
- Reuse shared schemas (**MoneyCents**, **UuidV4**, etc.) in `discovery.yaml` / `_components.yaml`.

**Suggested `operationId`:** `discovery_product_get` (ADR-0098).

**Product metadata fields:** [ADR-0124](./0124-pdp-product-metadata-fields.md).

**Offer availability:** [ADR-0125](./0125-pdp-offer-availability-enum.md). **Inclusion:** [ADR-0147](./0147-pdp-offer-inclusion-policy.md). **No purchasable offers:** **200** — [ADR-0170](./0170-pdp-without-purchasable-offers.md).

**Offer schema:** [ADR-0126](./0126-product-offer-schema.md) (`ProductOffer`).

**Related:** [ADR-0111](./0111-discovery-openapi-module-scope.md).