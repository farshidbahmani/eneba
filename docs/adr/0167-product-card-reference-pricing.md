# `ProductCard` reference price and discount display

**Status:** accepted (2026-11-25)  
**Phase:** 6 Specifications

**Context:** `ProductCard` ADR-0096; deals ADR-0014; listing price ADR-0011; money ADR-0114.

**Decision — pattern:** **DC-1** — optional **`referencePriceCents`** only; **no** API **`discountPercent`**.

---

## `listingPriceCents`

- **Required** on **`ProductCard`**.
- **Authoritative** current listing price (min eligible offer — ADR-0011).

## `referencePriceCents` (optional)

- **Include** only when a **genuine** reference price is **explicitly seeded** (catalog/fixtures).
- **Omit** the property when no valid reference exists — **do not** send `null` as a stand-in unless OpenAPI uses optional absent semantics consistently.
- **Do not** invent, infer, or compute reference prices at read time.

## Forbidden in MVP API

- **`discountPercent`** (or equivalent) on **`ProductCard`** or any other **MVP** buyer-facing response schema.

## Frontend (display only)

- May compute a **display** percentage when **both** prices exist and **`referencePriceCents` > `listingPriceCents`**.
- **Do not** show discount claims when **`referencePriceCents`** is absent or not greater than listing price.

**Related:** [ADR-0096](./0096-product-card-schema.md), [ADR-0014](./0014-deals-and-reference-pricing.md), [ADR-0128](./0128-homepage-deals-product-card.md).