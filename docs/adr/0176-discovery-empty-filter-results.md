# Discovery empty filter/search results

**Status:** accepted (2026-11-25)  
**Phase:** 6 Specifications

**Context:** Store listing ADR-0098; search ADR-0099; pagination ADR-0097, ADR-0135; pagination input ADR-0137.

**Decision — pattern:** **FM-1** — **HTTP 200** with an **empty** page when **no products match**.

**Search — pattern:** **SM-1** — **same as FM-1** for **`GET /api/v1/search/products`** with valid **`q`** and **zero hits**; **do not** use a dedicated “no results” **404** (**SM-2** rejected).

---

## Endpoints

| Endpoint | When no matches |
| --- | --- |
| **`GET /api/v1/products`** | **200** — `{ items: [], total: 0, limit, offset }` |
| **`GET /api/v1/search/products`** | **200** — same envelope (valid **`q`**) |

## Rules

- **Do not** return **404** for “no products match filters/search”.
- **`total`** is **0** (exact count per ADR-0135).
- Valid **`offset` ≥ `total`** with **`total: 0`** → **200**, `items: []` (ADR-0137).
- Invalid filters/query → **422** (ADR-0132, ADR-0133), not empty success conflated with validation failure.

**Related:** [ADR-0098](./0098-store-products-list-route.md), [ADR-0099](./0099-global-search-route.md), [ADR-0137](./0137-pagination-input-validation.md).