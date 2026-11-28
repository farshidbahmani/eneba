# Deals block and reference pricing

**Status:** accepted (2026-11-25)

**Context:** Homepage “Deals / on sale” block (ADR-0010) must be server-driven. Listing price comes from offers (ADR-0011); MVP has no promotion engine.

**Decision — featured in Deals block:**

- Inclusion is **explicit**: product has **`isDeal`** true and/or appears on a **curated deals list** in seeds/fixtures.
- Being featured is **independent** of having a calculated discount.

**Decision — reference price (optional on product):**

- Product may have **`referencePriceCents`** (optional, EUR minor units).
- **`listingPriceCents`** still derived from eligible offers only (ADR-0011).

**Decision — discount display:**

- API: **no** **`discountPercent`**; optional **`referencePriceCents`** only when seeded — [ADR-0167](./0167-product-card-reference-pricing.md) (**DC-1**).
- UI: show reference / strikethrough and may derive **display %** only when `referencePriceCents` > `listingPriceCents`.
- Product **may** appear in Deals **without** reference price → **no** invented discount UI.
- **Minimum discount %** to show badge: **OPEN** (frontend/product).

**Decision — out of scope:**

- Runtime promotion engine
- Automatic deal qualification from price alone (without `isDeal` / curation)

**Conceptual distinction:**

| Concept | Meaning |
| --- | --- |
| **Featured deal** | Editorial/curation: `isDeal` or deals list says “show on homepage Deals block.” |
| **Verifiable discount** | Factual comparison: `referencePriceCents` > `listingPriceCents`; UI may show was/now and %. |

A product can be **featured** without **verifiable discount**; can have **verifiable discount** without being in Deals block (unless also flagged); Deals block uses **feature** flag, display uses **reference** when valid.

**Trade-offs:**

| Topic | Implication |
| --- | --- |
| referencePrice on product | Not per-offer; compare to aggregate listing price |
| Stale reference | If cheapest offer rises above reference, discount UI hides or shows 0% — behavior **OPEN** |
| Deals API | Returns product cards + optional discount fields when valid |
| Seeds | Curators set `isDeal` and optional `referencePriceCents` |