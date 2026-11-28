# `PaginatedMeta` and flat list response envelope

**Status:** accepted (2026-11-25)  
**Phase:** 6 Specifications

**Context:** Pagination envelope ADR-0097; shared components ADR-0087.

**Decision — pattern:** **PG-3** (revised) — reusable **`PaginatedMeta`**; **operation-specific** `items`; **flat** top-level JSON per ADR-0097.

---

## `PaginatedMeta` (`_components.yaml`)

Required properties:

| Property | Schema |
| --- | --- |
| **`total`** | `integer`, `minimum: 0` |
| **`limit`** | `integer`, `minimum: 1` |
| **`offset`** | `integer`, `minimum: 0` |

## List response composition

Each **list** operation defines its own response schema with:

- **`items`:** array of operation-specific item type (`ProductCard`, order summary, etc.)
- **`total`**, **`limit`**, **`offset`:** at the **same level** as `items` (ADR-0097)

**Do not** nest pagination fields under a **`meta`** property in the **wire JSON**.

**OpenAPI authoring:** compose with **`allOf`** (or equivalent valid composition):

1. Object with required **`items`** (array)
2. **`$ref`** to **`PaginatedMeta`** for **`total`**, **`limit`**, **`offset`**

**Example wire shape (unchanged):**

```json
{
  "items": [],
  "total": 120,
  "limit": 24,
  "offset": 0
}
```

When **`offset` ≥ `total`** on a **valid** request → **200**, empty **`items`** — [ADR-0137](./0137-pagination-input-validation.md).

**Related:** [ADR-0097](./0097-pagination-envelope.md), [ADR-0087](./0087-openapi-shared-components.md), [ADR-0137](./0137-pagination-input-validation.md).