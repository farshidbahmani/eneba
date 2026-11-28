# Orders list inclusion filter

**Status:** accepted (2026-11-25)  
**Phase:** 6 Specifications

**Context:** Orders list ADR-0102; summary schema ADR-0156; order status ADR-0028; buyer scope ADR-0044.

**Decision — pattern:** **OF-1** — include **all** buyer orders.

---

## `GET /api/v1/orders`

- Return **every** order owned by the authenticated buyer whose **`status`** is a valid **`OrderStatus`** (ADR-0156).
- **No** default exclusion of **`cancelled`**, **`expired`**, **`payment_failed`**, or other terminal/non-terminal statuses.
- **No** status filter query parameters in MVP.

## Pagination and count

- **`total`** and **`items`** reflect the **full** included set (ADR-0138).
- Ordering unchanged — [ADR-0155](./0155-orders-list-ordering.md).

**Related:** [ADR-0102](./0102-orders-list-and-detail-routes.md), [ADR-0156](./0156-order-list-summary-schema.md).