# Paginated collection response envelope

**Status:** accepted (2026-11-25)  
**Phase:** 6 Specifications

**Context:** Offset pagination policy ADR-0056; shared components ADR-0087.

**Decision — pattern:** **G1** — **offset/limit** query params and matching response envelope.

---

## Request (query)

| Param | Role |
| --- | --- |
| **`limit`** | Page size |
| **`offset`** | Zero-based offset into result set |

**Example:** `GET /api/v1/products?limit=24&offset=0`

**Forbidden in MVP:** cursor-based pagination; **`page`** / **`pageSize`** query params.

## Response body

| Field | Role |
| --- | --- |
| **`items`** | Array of resources for this page |
| **`total`** | Exact matching-row count — Discovery products [ADR-0135](./0135-discovery-pagination-exact-total.md); orders [ADR-0138](./0138-orders-pagination-exact-total.md) |
| **`limit`** | Echo applied limit (after defaults/clamps) |
| **`offset`** | Echo applied offset |

```json
{
  "items": [],
  "total": 120,
  "limit": 24,
  "offset": 0
}
```

## Behavior (ADR-0056 preserved)

- **Defaults:** store/search (and similar Discovery collections) default **`limit` 24**; **orders** list default **`limit` 20**.
- **Database-level** pagination — **not** in-memory slicing.
- **Deterministic ordering** with unique **secondary sort key**.
- **Same envelope** for **all** paginated collection responses in MVP.
- Invalid pagination params → **422** **Problem Details** (ADR-0055); valid **`offset` ≥ `total`** → **200** empty **`items`** — [ADR-0137](./0137-pagination-input-validation.md).

**OPEN:**

- List response OpenAPI composition — [ADR-0116](./0116-paginated-meta-schema.md)

**Related:** [ADR-0056](./0056-api-pagination.md), [ADR-0087](./0087-openapi-shared-components.md).