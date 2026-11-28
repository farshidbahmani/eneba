# Validation Problem `type` registry (route families)

**Status:** accepted (2026-11-25)  
**Phase:** 6 Specifications

**Context:** Problem convention ADR-0086; Problem schema ADR-0122; validation ADR-0057; store listing ADR-0132; search ADR-0133, ADR-0134; pagination ADR-0136, ADR-0137.

**Decision — pattern:** **PR-2** — **one canonical relative `type` per validation route family** (not one global type, not per-field types).

---

## Registry (MVP — partial)

| Relative `type` | HTTP | Use when |
| --- | ---: | --- |
| **`/problems/discovery/invalid-query`** | **422** | **`GET /api/v1/search/products`**: invalid or missing **`q`** (missing, blank after trim, too short, too long) |
| **`/problems/discovery/invalid-filter`** | **422** | **`GET /api/v1/products`** or **`GET /api/v1/search/products`**: invalid **`platform`**, **`region`**, **`genre`**, **`sort`**, **`minPriceCents`**, **`maxPriceCents`** (including unsupported values, malformed, **`min` > `max`**, any bad element in a repeated param) — search filters/sort [ADR-0177](./0177-search-catalog-filters.md), [ADR-0178](./0178-search-optional-sort.md) |
| **`/problems/pagination/invalid-query`** | **422** | Any paginated list: invalid **`limit`** or **`offset`** (malformed, non-integer, negative, **`limit` < 1**, **`limit` > endpoint max) |

**Cross-cutting (UV-1):** malformed **UUID v4** on any validated public id field → **`/problems/validation/invalid-uuid`** — [ADR-0153](./0153-malformed-uuid-problem-type.md).

**Order / checkout (CT-2):** [ADR-0165](./0165-checkout-409-problem-types.md) — **`/problems/order/review-drift`**, **`/problems/order/review-consumed`**.

**Not found (NF-1):** **`/problems/not-found`** — [ADR-0172](./0172-not-found-problem-type.md).

## Contract

- Register these **stable relative paths** in **`docs/api/v1/problems.yaml`** and **`$ref`** from module operations (ADR-0181 **PR-4**).
- **HTTP 422** for all cases above.

## Runtime

- Resolve to **absolute** URIs via **`CANONICAL_APP_URL`** (ADR-0179, ADR-0086).
- **Never** derive `type` from the request **`Host`** header.

## Field detail

- Use the **`errors`** extension (**`ValidationError[]`**, ADR-0163) for field-level detail where applicable.
- **Do not** introduce separate Problem **`type`** values per field.

## Response shape

- Conform to shared RFC 9457 **`Problem`** (**Pr-1**, ADR-0122).

**OPEN:**

- Additional **`type`** entries for other modules (cart, checkout, identity, …) — separate ADRs / registry updates

**Related:** [ADR-0086](./0086-problem-details-type-uris.md), [ADR-0132](./0132-store-listing-query-validation.md), [ADR-0133](./0133-search-query-blank-validation.md), [ADR-0134](./0134-search-query-minimum-length.md), [ADR-0137](./0137-pagination-input-validation.md).