# API list pagination

**Status:** accepted (2026-11-25)  
**Phase:** 4 Architecture (REST)

**Decision — style:** **offset/limit** (Option A) for all MVP lists. **Cursor/keyset OUT** unless performance later requires.

**Wire format (query + JSON envelope):** [ADR-0097](./0097-pagination-envelope.md) — `offset` + `limit`; response `items`, `total`, `limit`, `offset`.

**Defaults:**

| Collection | Default `limit` | Max `limit` |
| --- | --- | --- |
| Store / search (Discovery product lists) | **24** | **48** |
| Orders list | **20** | **20** |

Per-endpoint caps and **422** over max — [ADR-0136](./0136-pagination-limit-caps.md).

**Decision — behavior:**

- Validate pagination params; reject invalid values (**Problem Details** ADR-0055).
- **Deterministic sort** with unique secondary key (product id, order id, etc.). Store listing: **`productId` asc** — [ADR-0151](./0151-store-listing-sort-default-and-stability.md). Search: relevance + **`productId` asc** — [ADR-0154](./0154-search-results-ordering.md). Orders list: **`placedAt` desc + `orderId` asc** — [ADR-0155](./0155-orders-list-ordering.md).
- Paginate at **database** query level, not in-memory slice.
- **Consistent** list response envelope across endpoints.

**Pagination input validation:** [ADR-0137](./0137-pagination-input-validation.md).

**Exact `total`:** Discovery products [ADR-0135](./0135-discovery-pagination-exact-total.md); orders [ADR-0138](./0138-orders-pagination-exact-total.md).