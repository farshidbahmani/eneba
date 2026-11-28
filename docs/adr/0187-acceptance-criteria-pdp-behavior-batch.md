# Acceptance criteria: F-PRODUCT PDP behavior batch

**Status:** accepted (2026-11-25)  
**Phase:** 6 Specifications

**Context:** PDP shape ADR-0146, ADR-0123; offers ADR-0147 (**UO-3**), ADR-0125; no purchasable offers ADR-0170 (**PD-200**); listing eligibility ADR-0169; batch ADR-0186.

**Decision — pattern:** **AE-7** — **`AC-025`…`AC-029`** document **F-PRODUCT** PDP **success** invariants on **`discovery_product_get`**.

---

## Batch 5 scope

| `AC-###` | Behavior under test |
| --- | --- |
| **AC-025** | **`offers`** sorted **`priceCents` ascending** |
| **AC-026** | **`inactive`** offers **omitted** (**UO-3**) |
| **AC-027** | **`out_of_stock`** active offers **included** when present |
| **AC-028** | **PD-200** — known product with **no** included offers → **200**, `offers: []` |
| **AC-029** | **PD-200** — product **excluded** from listing/search (**LC-1**) still **200** with detail |

## Rules

- Criteria assert **HTTP 200** unless paired with separate error ACs (AC-018, AC-019).
- **`AC-030`** is the **next free** id.

**Related:** [ADR-0186](./0186-acceptance-criteria-search-behavior-batch.md), [ADR-0147](./0147-pdp-offer-inclusion-policy.md), [ADR-0170](./0170-pdp-without-purchasable-offers.md), [ADR-0169](./0169-catalog-listing-eligibility.md).