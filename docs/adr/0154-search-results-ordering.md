# Global search results ordering

**Status:** accepted (2026-11-25)  
**Phase:** 6 Specifications

**Context:** Search behavior ADR-0012; route ADR-0099; pagination ADR-0056, ADR-0097; public ids ADR-0107.

**Decision — pattern:** **SR-1** — **relevance** primary; **`productId`** tie-break when **`sort`** is **omitted** (**SS-3** — [ADR-0178](./0178-search-optional-sort.md)).

**Endpoint:** **`GET /api/v1/search/products`**

---

## Sort order (default — `sort` omitted)

1. **Primary:** **relevance** descending (pg_trgm **similarity** score — ADR-0012).
2. **Secondary:** **`productId` ascending** when similarity ties.

## Rules

- **Deterministic** ordering across paginated requests for the same **`q`**, filters, and **`sort`** context (ADR-0056).
- **Do not** expose raw similarity scores or rank fields in **`ProductCard`** responses in MVP (ranking is server-side only).
- Client **`sort`** when **provided** → **`ProductListSort`** replaces relevance — [ADR-0178](./0178-search-optional-sort.md).

**OPEN (Phase 2):**

- Exact-match or title-length boosts before **`productId`** tie-break

**Related:** [ADR-0012](./0012-product-search-pg-trgm.md), [ADR-0099](./0099-global-search-route.md), [ADR-0151](./0151-store-listing-sort-default-and-stability.md).