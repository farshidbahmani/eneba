# Pagination `limit` defaults and maximums

**Status:** accepted (2026-11-25)  
**Phase:** 6 Specifications

**Context:** Pagination policy ADR-0056; envelope ADR-0097; listing validation ADR-0132; Problem Details ADR-0055, ADR-0122.

**Decision — pattern:** **PL-3** — **per-endpoint** default and **maximum** `limit`; **422** when above max (**no clamping**).

---

## Endpoints

| Endpoint | Default `limit` | Maximum `limit` |
| --- | ---: | ---: |
| **`GET /api/v1/products`** | **24** | **48** |
| **`GET /api/v1/search/products`** | **24** | **48** |
| **`GET /api/v1/orders`** | **20** | **20** |

When **`limit`** is **omitted**, apply the endpoint **default**.

## Over-maximum

- **`limit` > maximum** for the route → **HTTP 422** with **`application/problem+json`** (ADR-0055, ADR-0122, ADR-0057).
- **Do not** silently **clamp** or rewrite an excessive **`limit`**.
- Echo the **applied** **`limit`** in the response envelope only for **valid** requests (ADR-0097).

## Scope of consistency

- Same validation for **authenticated** and **anonymous** callers where the endpoint is reachable (store/search: anonymous; orders: authenticated buyer only).

## Response envelope

Unchanged: **`{ items, total, limit, offset }`** (ADR-0097, ADR-0116).

**Input validation (`limit` / `offset`):** [ADR-0137](./0137-pagination-input-validation.md).

**Problem `type`:** **`/problems/pagination/invalid-query`** — [ADR-0139](./0139-validation-problem-type-registry.md).

**Related:** [ADR-0056](./0056-api-pagination.md), [ADR-0097](./0097-pagination-envelope.md), [ADR-0102](./0102-orders-list-and-detail-routes.md), [ADR-0137](./0137-pagination-input-validation.md).