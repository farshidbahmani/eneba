# Best Sellers homepage block

**Status:** accepted (2026-11-25)

**Context:** ADR-0010 includes a Best Sellers block with its own API. Store catalog sort S3 is explicitly out (ADR-0011).

**Decision:**

- Each product has a seeded **`salesCount`** (non-negative integer).
- Best Sellers endpoint returns **top 8** products by `salesCount` **descending**.
- **Tie-break:** deterministic secondary sort (e.g. **product ID ascending**).
- Ranking is **independent of live order history** in MVP; `salesCount` is **demonstration data**, not a claim of real transactions.
- **No** `isBestSeller` flag and **no** manually curated best-seller list.
- Response uses standard **product-card** shape + `listingPriceCents` (and thumbnail per ADR-0015).

**OPEN:**

- Whether product-card includes `salesCount` visibly in UI (recommend hidden or subtle badge **OPEN**)

**Trade-offs:**

| Topic | Implication |
| --- | --- |
| Seed maintenance | Writers set plausible `salesCount` spread for visual ordering |
| Future | Could replace with rolled-up order metrics post-MVP via new ADR |
| vs Deals | Deals use `isDeal`; best sellers use numeric rank only |