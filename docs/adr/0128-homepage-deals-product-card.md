# Homepage `deals` block shape

**Status:** accepted (2026-11-25)  
**Phase:** 6 Specifications

**Context:** Homepage aggregate ADR-0100; ProductCard ADR-0096; deals ADR-0014.

**Decision — pattern:** **HD-1**

---

## `deals` block

- **Type:** **`ProductCard[]`** (`$ref` shared schema).
- **Membership:** only products with **`isDeal: true`** (seed/catalog curation per ADR-0014).
- Every returned card **MUST** have **`isDeal: true`** (required boolean — ADR-0175).
- **`referencePriceCents`** per ADR-0167; **no** API **`discountPercent`**.

## Rules

- **Do not** infer deals from cross-seller price comparisons alone.
- **No** automatic promotion-engine logic; **respect** explicit **`isDeal`** flag.
- Curated **Discovery read model**, not dynamic promotions.
- **Do not** add **`dealsLimit`** or similar response metadata for this block.
- **Maximum** **12** cards; **order** = seed curation order — [ADR-0168](./0168-homepage-deals-max-count.md) (**HD-2**, **HO-1**).

**Related:** [ADR-0100](./0100-homepage-aggregate-endpoint.md), [ADR-0014](./0014-deals-and-reference-pricing.md), [ADR-0168](./0168-homepage-deals-max-count.md).