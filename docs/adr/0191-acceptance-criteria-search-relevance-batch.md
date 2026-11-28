# Acceptance criteria: F-SEARCH relevance batch (ADR-0012 fixtures)

**Status:** accepted (2026-11-25)  
**Phase:** 6 Specifications

**Context:** pg_trgm search ADR-0012 (acceptance query table); ordering ADR-0154 (**SR-1**); seed showcase ADR-0016; success batch ADR-0186 (**AE-4**) deferred SR-1 rows.

**Decision — pattern:** **AE-8** — **`AC-035`…`AC-039`** assert **`discovery_products_search`** finds each **seed** canonical title for the fixed **ADR-0012** queries with **`sort` omitted** (**SR-1** default).

---

## Batch 7 scope

| `AC-###` | Canonical seed title | Query `q` (after trim) |
| --- | --- | --- |
| **AC-035** | Cyberpunk 2077 | `cyberpunk` |
| **AC-036** | Cyberpunk 2077 | `cybrpunk` |
| **AC-037** | Elden Ring | `eldenn ring` |
| **AC-038** | Hogwarts Legacy | `hogwart legacy` |
| **AC-039** | Red Dead Redemption 2 | `redemtion` |

## Rules

- Criteria assert **HTTP 200** and a paginated **`ProductCard`** envelope (ADR-0099, ADR-0118).
- Seed catalog **MUST** include products whose **`title`** equals the canonical strings above, with **≥ 1** listing-eligible offer (**ADR-0016**, **LC-1** ADR-0169).
- Match **MUST** be by **product name** (pg_trgm — ADR-0012); criteria do **not** require exposing similarity scores.
- **`sort`** **MUST** be **omitted** so **SR-1** applies (not **SS-3** — ADR-0178).
- **AC-035** additionally asserts **SR-1** primary rank: the Cyberpunk 2077 seed **MUST** be **`items[0]`** when **`total` ≥ 1** for `q=cyberpunk`.
- **AC-036**–**AC-039**: the named seed product **MUST** appear in **`items`** (any position on the page returned by default pagination).
- **`AC-040`** is the **next free** id.

**OPEN (implementation):** exact pg_trgm threshold, index strategy — ADR-0012 Phase 2; pagination of ties beyond first page.

**Related:** [ADR-0186](./0186-acceptance-criteria-search-behavior-batch.md), [ADR-0012](./0012-product-search-pg-trgm.md), [ADR-0154](./0154-search-results-ordering.md), [ADR-0016](./0016-seed-volume-and-demo-fixtures.md).