# Orders list and detail routes

**Status:** accepted (2026-11-25)  
**Phase:** 6 Specifications

**Context:** Order history ADR-0006; authorization ADR-0044; pagination ADR-0097; key encryption ADR-0036; fulfillment ADR-0027; statuses ADR-0028+.

**Decision — pattern:** **O-A** — collection + detail only.

---

## Routes

| Method | Path | Role |
| --- | --- | --- |
| **GET** | `/api/v1/orders` | **Paginated** buyer-scoped **summaries**; default **`limit` 20**, max **20** (ADR-0136) |
| **GET** | `/api/v1/orders/{orderId}` | **`OrderDetailResponse`** — **`order`** + **`lines`**; keys when **`fulfilled`** (ADR-0158) |

**Parameter:** `{orderId}` — **UUID**.

---

## Requirements

- **List** response **MUST NOT** expose decrypted or raw digital keys (ADR-0006).
- Paginated list **`total`** is **exact** for the buyer scope — [ADR-0138](./0138-orders-pagination-exact-total.md).
- List ordering: **`placedAt` desc**, **`orderId` asc** tie-break; no client **`sort`** — [ADR-0155](./0155-orders-list-ordering.md).
- **Detail** is the **sole** buyer-facing API for purchased **keys** (no separate **`/keys`** route in MVP).
- **No** **`GET /api/v1/orders/current-pending`** (or similar) in MVP.
- **Ownership:** authenticated **server-side buyer** + **Order Voter** / buyer-scoped queries (ADR-0044).
- **Cross-owner** or missing order → **404** Problem (ADR-0044, ADR-0055).
- **Authorize before** decrypting or returning keys (ADR-0036, ADR-0044).
- Preserve **status** and **fulfillment** rules from approved order/payment ADRs.

**Suggested `operationId`s:**

- `order_orders_list`
- `order_order_get`

**List item schema:** **`OrderSummary`** — [ADR-0156](./0156-order-list-summary-schema.md).

**List filter:** all statuses included — [ADR-0157](./0157-orders-list-inclusion-filter.md).

**Key wire shape:** **`keys: string[]`** on **`OrderLine`** when **`fulfilled`** — [ADR-0159](./0159-order-line-digital-keys-wire-shape.md).

**Reveal UX:** [ADR-0160](./0160-order-key-reveal-ux.md).

**Related:** [ADR-0006](./0006-order-history-and-key-access.md), [ADR-0097](./0097-pagination-envelope.md).