# `ProductCard.isDeal` always required

**Status:** accepted (2026-11-25)  
**Phase:** 6 Specifications

**Context:** `ProductCard` ADR-0096; deals ADR-0014; homepage deals ADR-0128.

**Decision — pattern:** **ID-1** — **`isDeal`** is a **required** boolean on **every** `ProductCard`.

---

## Rules

| Surface | **`isDeal`** |
| --- | --- |
| **`GET /products`**, **`GET /search/products`** | **`true`** or **`false`** from catalog seed |
| Homepage **`bestSellers`**, **`deals`** | Required; **`deals`** block **must** be **`true`** (ADR-0128) |
| Any other **`ProductCard`** use | **`true`** or **`false`** — **never omit** |

- **Do not** omit **`isDeal`** when `false`.
- **Do not** omit the property to mean “not a deal”.

**Related:** [ADR-0096](./0096-product-card-schema.md), [ADR-0014](./0014-deals-and-reference-pricing.md), [ADR-0128](./0128-homepage-deals-product-card.md).