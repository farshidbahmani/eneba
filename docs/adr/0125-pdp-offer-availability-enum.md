# PDP offer `availability` enum

**Status:** accepted (2026-11-25)  
**Phase:** 6 Specifications

**Context:** PDP offers ADR-0123; ADR-0018; cart validation ADR-0035.

**Decision — pattern:** **AV-3**

---

## Response policy

- Which rows appear in PDP **`offers`** — [ADR-0147](./0147-pdp-offer-inclusion-policy.md) (**UO-3**).
- Each **included** offer exposes **`availability`** — **exactly:**

| Value | Meaning |
| --- | --- |
| **`in_stock`** | Offer **active**; sufficient inventory to be **purchasable** |
| **`out_of_stock`** | Offer **active**; **no** available inventory |
| **`inactive`** | Offer **not eligible** for purchase (regardless of inventory) |

## Rules

- **`in_stock`** and **`out_of_stock`** active offers **included**; **`inactive`** offers **excluded** from PDP — ADR-0147.
- Only **`in_stock`** offers are **purchasable**; **backend MUST re-validate** on cart mutation and checkout — PDP signal is **not** authorization (ADR-0035, ADR-0004).
- **Do not** expose exact numeric **stock counts** on PDP in MVP.

**OPEN:**

- Capped stock display (e.g. **`5+`**) on PDP or elsewhere
- Whether cart uses same enum vs separate stale-line rules

**Related:** [ADR-0123](./0123-pdp-response-shape.md), [ADR-0018](./0018-product-detail-page.md).