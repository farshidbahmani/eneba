# `ProductCard.productId` wire type

**Status:** accepted (2026-11-25)  
**Phase:** 6 Specifications

**Context:** `ProductCard` ADR-0096; public ids ADR-0107; shared components ADR-0087.

**Decision — pattern:** **UI-1** — **`productId`** uses shared **`UuidV4`** schema.

---

## OpenAPI

On **`ProductCard`** in **`_components.yaml`**:

| Field | Schema |
| --- | --- |
| **`productId`** | **`$ref: UuidV4`** |

## Consistency

- Same identifier type as **`ProductDetail.productId`**, path **`{productId}`**, and ADR-0107 public resource rules.
- Malformed ids → **422** **`/problems/validation/invalid-uuid`** (ADR-0153).

**Related:** [ADR-0096](./0096-product-card-schema.md), [ADR-0107](./0107-public-api-uuid-v4-ids.md), [ADR-0146](./0146-pdp-openapi-schema-composition.md).