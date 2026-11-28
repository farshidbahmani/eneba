# Acceptance criteria: F-STORE filter/sort batch

**Status:** accepted (2026-11-25)  
**Phase:** 6 Specifications

**Context:** Batch 1 ADR-0183; store listing ADR-0117, ADR-0131, ADR-0173, ADR-0151; empty results ADR-0176; acceptance format ADR-0085.

**Decision — pattern:** **AE-2** — **`AC-005`…`AC-009`** document **F-STORE** **success** filter/sort/pagination **behavior** before Discovery **validation error** ACs.

---

## Batch 2 scope

| `AC-###` | Behavior under test |
| --- | --- |
| **AC-005** | Multi-value **OR** within one facet dimension (repeated query params) |
| **AC-006** | **AND** across facet dimensions |
| **AC-007** | **Price** bounds (`min` only, `max` only, or both) narrow results on **`listingPriceCents`** |
| **AC-008** | **FM-1** — valid filters, zero matches → **200** empty page |
| **AC-009** | Client **`sort=price_asc`** orders by ascending listing price |

All use **`operationId`** **`discovery_products_list`**; assert **HTTP 200** unless noted.

## Rules

- **Do not** assert Problem responses in this batch — error ACs **AC-010–019** in [ADR-0185](./0185-acceptance-criteria-discovery-errors-batch.md) (**AE-1**).
- Search filter/sort behavior: **AC-020–024** — [ADR-0186](./0186-acceptance-criteria-search-behavior-batch.md) (**AE-4**).

**Related:** [ADR-0183](./0183-acceptance-criteria-first-batch.md), [ADR-0131](./0131-multi-value-filter-query-encoding.md), [ADR-0173](./0173-store-price-filter-bounds.md), [ADR-0176](./0176-discovery-empty-filter-results.md).