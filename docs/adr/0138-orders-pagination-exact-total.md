# Orders list — exact `total`

**Status:** accepted (2026-11-25)  
**Phase:** 6 Specifications

**Context:** Pagination envelope ADR-0097; Discovery exact total ADR-0135; orders routes ADR-0102; buyer scoping ADR-0044.

**Decision — pattern:** **OT-1** — **exact** `total` on **`GET /api/v1/orders`**.

---

## Semantics

- **`total`** is the **exact** count of orders matching the **authenticated buyer’s** scoped query **before** **`limit`** / **`offset`** (ADR-0044).
- **Required** in `{ items, total, limit, offset }` (ADR-0097, ADR-0116).

## Implementation

- Use an **equivalent exact count** with the **same** buyer filters / predicates as the list query.
- **Do not** estimate, approximate, or **cap** silently.
- Same future rule as ADR-0135: performance-driven contract changes require a **new ADR**.

**Related:** [ADR-0135](./0135-discovery-pagination-exact-total.md), [ADR-0102](./0102-orders-list-and-detail-routes.md), [ADR-0097](./0097-pagination-envelope.md).