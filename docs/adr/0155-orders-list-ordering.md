# Orders list default ordering

**Status:** accepted (2026-11-25)  
**Phase:** 6 Specifications

**Context:** Orders routes ADR-0102; order history ADR-0006; pagination ADR-0056, ADR-0097; timestamps ADR-0078; public ids ADR-0107.

**Decision — pattern:** **OL-1** — **`placedAt` descending**; **`orderId` ascending** tie-break.

**Endpoint:** **`GET /api/v1/orders`**

---

## Sort order

1. **Primary:** **`placedAt` descending** (newest orders first).
2. **Secondary:** **`orderId` ascending** when placement time ties.

## Rules

- **Fixed** server-side ordering — **no** client **`sort`** query parameter on orders list in MVP.
- **Deterministic** across paginated pages for the authenticated buyer (ADR-0056).
- **`placedAt`** on list (and detail where exposed) uses **ISO-8601 UTC instant** with **`Z`** (ADR-0078).

## Semantics

- **`placedAt`** is the buyer-visible **order placement** timestamp (order history “order date” — ADR-0006).

**Related:** [ADR-0102](./0102-orders-list-and-detail-routes.md), [ADR-0006](./0006-order-history-and-key-access.md), [ADR-0078](./0078-utc-timezone.md).