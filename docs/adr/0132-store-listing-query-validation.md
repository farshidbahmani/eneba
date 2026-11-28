# Discovery listing filter query validation (`GET /products`, `GET /search/products`)

**Status:** accepted (2026-11-25)  
**Phase:** 6 Specifications

**Context:** Store filters ADR-0117, ADR-0011; multi-value encoding ADR-0131; validation split ADR-0057; Problem Details ADR-0055, ADR-0122.

**Decision — pattern:** **IV-1** — **fail fast** with **HTTP 422**; **no** silent ignore or partial application.

---

## Scope

Query parameters on **`GET /api/v1/products`** and **`GET /api/v1/search/products`** ([ADR-0177](./0177-search-catalog-filters.md), [ADR-0178](./0178-search-optional-sort.md)): **`platform`**, **`region`**, **`genre`**, **`minPriceCents`**, **`maxPriceCents`**, **`sort`** (plus **`limit`** / **`offset`** per [ADR-0137](./0137-pagination-input-validation.md)).

## Rules

| Case | Response |
| --- | --- |
| Unknown **`platform`**, **`region`**, or **`genre`** token (not in ADR-0140 enums) | **422** |
| Invalid **`sort`** when **provided** (empty, unsupported, not in **`ProductListSort`**) | **422** |
| **`sort` omitted** on **`GET /products`** | Apply default **`name_asc`** (ADR-0151) — **not** an error |
| **`sort` omitted** on **`GET /search/products`** | Apply **SR-1** relevance order (ADR-0154, ADR-0178) — **not** an error |
| Malformed or invalid **`minPriceCents`** / **`maxPriceCents`** (type/range rules) | **422** |
| **`minPriceCents` > `maxPriceCents`** when both present | **422** |
| Repeated multi-value param with **any** invalid element | **422** for the **whole request** (do not drop individual values) |

## Response contract

- **`application/problem+json`** per RFC 9457 (ADR-0055).
- Conform to shared **`Problem`** schema (**Pr-1**, ADR-0122).
- Request-shape failures mapped via Symfony Validator on listing **request DTOs** (ADR-0057); include **`errors`** extension when field-level detail is available.

## Forbidden in MVP

- Silently ignoring invalid filter/sort/price values.
- Applying a subset of valid values after discarding invalid ones from the same parameter.

**Problem `type`:** **`/problems/discovery/invalid-filter`** — [ADR-0139](./0139-validation-problem-type-registry.md).

**Price bounds:** independent optional min/max — [ADR-0173](./0173-store-price-filter-bounds.md).

**Related:** [ADR-0117](./0117-store-listing-query-parameters.md), [ADR-0177](./0177-search-catalog-filters.md), [ADR-0178](./0178-search-optional-sort.md), [ADR-0131](./0131-multi-value-filter-query-encoding.md), [ADR-0173](./0173-store-price-filter-bounds.md).