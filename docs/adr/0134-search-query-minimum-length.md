# Global search `q` length bounds

**Status:** accepted (2026-11-25)  
**Phase:** 6 Specifications

**Context:** Blank `q` validation ADR-0133; search params ADR-0118; pg_trgm ADR-0012.

**Decisions:**

- **QL-2** — **minimum 2** characters after trim.
- **QM-2** — **maximum 128** Unicode characters after trim.

---

## Order of operations

On **`GET /api/v1/search/products`**:

1. **Trim** leading and trailing whitespace (ADR-0133).
2. Apply **blank** rules (ADR-0133).
3. Apply **length** rules below **before** executing search (ADR-0012).

## Length counting

- Measure **Unicode character** length (not UTF-8 **byte** length).
- Enforce consistently in validation and OpenAPI constraints.

## Minimum (QL-2)

| After trim | Result |
| --- | --- |
| Length **0** | **422** (ADR-0133) |
| Length **1** | **422** |
| Length **≥ 2** | Passes minimum (subject to maximum) |

## Maximum (QM-2)

| After trim | Result |
| --- | --- |
| Length **≤ 128** | Passes maximum (subject to minimum) |
| Length **> 128** | **HTTP 422** with **`application/problem+json`** (ADR-0055, ADR-0122, ADR-0057) |

Do **not** execute search when over limit.

## Fail-fast

Same stance as listing query validation (ADR-0132): no search and no **200** with empty **`items`** for out-of-range length.

**Problem `type`:** **`/problems/discovery/invalid-query`** — [ADR-0139](./0139-validation-problem-type-registry.md).

**Related:** [ADR-0133](./0133-search-query-blank-validation.md), [ADR-0118](./0118-search-query-parameters.md).