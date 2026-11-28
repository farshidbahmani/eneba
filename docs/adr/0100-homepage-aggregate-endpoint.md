# Homepage aggregate endpoint

**Status:** accepted (2026-11-25); **wire shape** updated (2026-11-26) — **`sections[]`** per [ADR-0200](./0200-storefront-content-database-driven.md); still **one** `GET /api/v1/homepage`  
**Phase:** 6 Specifications

**Context:** Homepage blocks ADR-0010; URL conventions ADR-0093; ProductCard ADR-0096; F-HOME.

**Decision — pattern:** **H-B** — **one** public HTTP endpoint with **aggregated** JSON.

**Route:** **`GET /api/v1/homepage`**

---

## Response (top-level keys)

| Key | Block (ADR-0010) |
| --- | --- |
| **`banner`** | Hero banner (block 1) |
| **`bestSellers`** | Best sellers (block 2) |
| **`deals`** | Deals / on sale (block 3) |
| **`categoryShortcuts`** | Category shortcuts (block 5) |

Each block’s **schema is logically independent** within the aggregate. Empty states and required keys — [ADR-0143](./0143-homepage-response-empty-states.md).

---

## Architectural distinction (ADR-0010 compliance)

- **HTTP:** **One** request loads the homepage for the SPA.
- **Backend:** Each block **MUST** still use its **own independent Discovery query / read operation** and data source (ADR-0010 spirit).
- **Do not** hardcode block content in the frontend.
- **Do not** introduce **separate public HTTP endpoints** per block in MVP.
- If a block is **empty** or **unavailable**, **other blocks MUST still return** (partial homepage OK).

**Suggested `operationId`:** `discovery_homepage_get` (singleton resource per ADR-0092).

**`bestSellers`:** array of **`ProductCard`** — [ADR-0127](./0127-homepage-best-sellers-product-card.md).

**`deals`:** **`ProductCard[]`**, `isDeal: true` only — [ADR-0128](./0128-homepage-deals-product-card.md).

**`categoryShortcuts`:** **`CategoryShortcut[]`** — [ADR-0129](./0129-homepage-category-shortcuts.md), [ADR-0148](./0148-category-shortcut-schema.md).

**`banner`:** object or **`null`** — [ADR-0130](./0130-homepage-banner-shape.md).

**OPEN:**

- Whether aggregate handler calls four query handlers sync vs internal composition **OPEN** (implementation)
- Block 4 omission (ADR-0010 skipped #4) — document in schema only

**Related:** [ADR-0010](./0010-homepage-blocks.md), [ADR-0017](./0017-best-sellers-homepage-block.md).