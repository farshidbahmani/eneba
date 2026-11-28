# Acceptance criteria: F-HOME behavior batch

**Status:** accepted (2026-11-25); **AC-030–034 retired** (2026-11-26) per [ADR-0201](./0201-acceptance-criteria-storefront-layout-batch.md)  
**Phase:** 6 Specifications

**Context:** Homepage aggregate ADR-0100; empty states ADR-0143 (**HE-3**); deals ADR-0168 (**HO-1**, **HD-2**); shortcuts ADR-0142 (**HL-3**); batch ADR-0187.

**Decision — pattern:** **AE-5** — **`AC-030`…`AC-034`** documented **F-HOME** invariants on the **legacy** fixed-key **`discovery_homepage_get`** (superseded by **SF-1** — ADR-0200).

---

## Batch 6 scope

| `AC-###` | Behavior under test |
| --- | --- |
| **AC-030** | **HE-3** — four required top-level keys always present |
| **AC-031** | **HE-3** — `bestSellers` / `deals` use `[]` when empty |
| **AC-032** | **HE-3** — `banner` is object or `null` only |
| **AC-033** | **HO-1** / **HD-2** — `deals` ≤ 12, seed order, `isDeal` cards |
| **AC-034** | **HL-3** — five frozen `categoryShortcuts` pairs in fixed order |

## Rules

- All criteria assert **HTTP 200** on **`discovery_homepage_get`**.
- **Next free** id after batch 6: **AC-035** (assigned in [ADR-0191](./0191-acceptance-criteria-search-relevance-batch.md) **AE-8**).

**Related:** [ADR-0187](./0187-acceptance-criteria-pdp-behavior-batch.md), [ADR-0143](./0143-homepage-response-empty-states.md), [ADR-0168](./0168-homepage-deals-max-count.md), [ADR-0142](./0142-homepage-category-shortcut-labels.md).