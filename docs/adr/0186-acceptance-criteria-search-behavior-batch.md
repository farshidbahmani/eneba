# Acceptance criteria: F-SEARCH behavior batch

**Status:** accepted (2026-11-25)  
**Phase:** 6 Specifications

**Context:** Search filters ADR-0177 (**SF-2**); sort ADR-0178 (**SS-3**); empty hits ADR-0176 (**SM-1**); relevance ADR-0154 (**SR-1**); batch sequence ADR-0185.

**Decision — pattern:** **AE-4** — **`AC-020`…`AC-024`** document **F-SEARCH** **success** filter, sort, and empty-result behavior on **`discovery_products_search`**.

---

## Batch 4 scope

| `AC-###` | Behavior under test |
| --- | --- |
| **AC-020** | **SF-2** — facet filters on search (multi-value **OR**) with valid **`q`** |
| **AC-021** | **SF-2** — combined facet filters (**AND** across dimensions) with valid **`q`** |
| **AC-022** | **SF-2** — price bound on search with valid **`q`** |
| **AC-023** | **SM-1** — valid **`q`** + filters matching nothing → **200** empty page |
| **AC-024** | **SS-3** — `sort=price_asc` overrides default relevance ordering |

**SR-1** seed fixtures: [ADR-0191](./0191-acceptance-criteria-search-relevance-batch.md) (**AE-8**, **`AC-035`…`AC-039`**).

## Rules

- All criteria assert **HTTP 200** on **`discovery_products_search`**.
- **`AC-025`** is the **next free** id.

**Related:** [ADR-0185](./0185-acceptance-criteria-discovery-errors-batch.md), [ADR-0177](./0177-search-catalog-filters.md), [ADR-0178](./0178-search-optional-sort.md), [ADR-0176](./0176-discovery-empty-filter-results.md).