# Store listing price filter bounds (`minPriceCents` / `maxPriceCents`)

**Status:** accepted (2026-11-25)  
**Phase:** 6 Specifications

**Context:** Store filters ADR-0011, ADR-0117; validation ADR-0132; `MoneyCents` ADR-0115.

**Decision — pattern:** **PF-1** — **independent optional** bounds.

---

## Query parameters

On **`GET /api/v1/products`**:

| Parameter | Rule |
| --- | --- |
| **`minPriceCents`** | Optional; when present, **`$ref: MoneyCents`** (ADR-0174) |
| **`maxPriceCents`** | Optional; when present, **`$ref: MoneyCents`** (ADR-0174) |

## Semantics

- **Either**, **both**, or **neither** may be sent.
- **Min only:** `listingPriceCents` ≥ **`minPriceCents`**.
- **Max only:** `listingPriceCents` ≤ **`maxPriceCents`**.
- **Both:** inclusive range; **`minPriceCents` > `maxPriceCents`** → **422** (ADR-0132).
- Compare against **`listingPriceCents`** (ADR-0011, ADR-0169).

## Validation

- Malformed or negative values → **422** **`/problems/discovery/invalid-filter`**.
- **Do not** require pairing min with max.

**Related:** [ADR-0117](./0117-store-listing-query-parameters.md), [ADR-0132](./0132-store-listing-query-validation.md), [ADR-0011](./0011-store-filters-and-sorting.md).