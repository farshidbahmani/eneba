# Order list summary schema (`OrderSummary`)

**Status:** accepted (2026-11-25)  
**Phase:** 6 Specifications

**Context:** Orders routes ADR-0102; order history ADR-0006; ordering ADR-0155; money ADR-0114; ids ADR-0107; pagination ADR-0097.

**Decision — pattern:** **OS-1** — shared **`OrderSummary`** for **`GET /api/v1/orders`** **`items`**.

**Location:** **`docs/api/v1/_components.yaml`**; list operation in **`order.yaml`**.

---

## `OrderSummary` (required fields)

| Field | Type | Rule |
| --- | --- | --- |
| **`orderId`** | **`$ref: UuidV4`** | Public order id |
| **`placedAt`** | string, **`format: date-time`** | ISO-8601 **UTC** instant with **`Z`** (ADR-0078) |
| **`status`** | **`$ref: OrderStatus`** | Canonical order **lifecycle** status (ADR-0028+) |
| **`totalCents`** | integer, **`minimum: 0`** | EUR cents (ADR-0114); no `currency` field |
| **`lineCount`** | integer, **`minimum: 0`** | Number of **order lines** |

## Excluded from list (MVP)

- **`paymentStatus`**, **`fulfillmentStatus`** — **`OrderDetail`** only — [ADR-0161](./0161-order-detail-payment-fulfillment-status.md).
- **Digital keys** or key material (ADR-0006).
- Line-level product/seller snapshots.

## `OrderStatus` enum (MVP wire values)

Align with approved lifecycle (e.g. ADR-0028, ADR-0026, ADR-0029):

- **`pending_payment`**
- **`fulfilled`**
- **`payment_failed`**
- **`cancelled`**
- **`expired`**
- **`inventory_conflict`**
- **`fulfillment_failed`**

Define as reusable **`OrderStatus`** in **`_components.yaml`**; **do not** split payment/fulfillment on the list.

## Access and pagination

- **Buyer-scoped** authenticated list (ADR-0044).
- Envelope **`{ items, total, limit, offset }`** (ADR-0097, ADR-0136, ADR-0138).

**List inclusion:** all buyer orders — [ADR-0157](./0157-orders-list-inclusion-filter.md).

**Related:** [ADR-0102](./0102-orders-list-and-detail-routes.md), [ADR-0155](./0155-orders-list-ordering.md), [ADR-0006](./0006-order-history-and-key-access.md).