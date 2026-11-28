# Order detail response schema

**Status:** accepted (2026-11-25)  
**Phase:** 6 Specifications

**Context:** Orders routes ADR-0102; snapshots ADR-0032; list summary ADR-0156; key access ADR-0006, ADR-0036; facets ADR-0140; money ADR-0114.

**Decision — pattern:** **OD-1** — top-level **`order`** + **`lines`**.

**Route:** **`GET /api/v1/orders/{orderId}`**  
**Shared schemas:** **`docs/api/v1/_components.yaml`**; operation in **`order.yaml`**.

---

## `OrderDetailResponse`

| Property | Type |
| --- | --- |
| **`order`** | **`$ref: OrderDetail`** |
| **`lines`** | **array** of **`$ref: OrderLine`** |

## `OrderDetail` (order-level)

**Required (MVP):**

| Field | Rule |
| --- | --- |
| **`orderId`** | **`$ref: UuidV4`** |
| **`placedAt`** | ISO-8601 UTC **`Z`** (ADR-0078) |
| **`status`** | **`$ref: OrderStatus`** (ADR-0156) |
| **`totalCents`** | integer ≥ 0, EUR cents (ADR-0114) |
| **`paymentStatus`** | **`$ref: PaymentStatus`** (ADR-0161) |
| **`fulfillmentStatus`** | **`$ref: FulfillmentStatus`** (ADR-0161) |

Detail-only — **not** on list (ADR-0156).

## `OrderLine` (snapshot fields)

**Source:** immutable **snapshots at order creation** only (ADR-0032) — **not** live Catalog/Offer.

| Field | Rule |
| --- | --- |
| **`orderLineId`** | **`$ref: UuidV4`** |
| **`productId`** | **`$ref: UuidV4`** — snapshot (ADR-0162) |
| **`productTitle`** | string |
| **`platform`** | **`$ref: Platform`** |
| **`region`** | **`$ref: Region`** |
| **`genre`** | **`$ref: Genre`** |
| **`sellerName`** | string |
| **`offerId`** | **`$ref: UuidV4`** (reference / traceability) |
| **`thumbnailUrl`** | absolute HTTPS URL |
| **`quantity`** | integer ≥ 1 |
| **`unitPriceCents`** | integer ≥ 0, EUR cents |
| **`lineTotalCents`** | integer ≥ 0, EUR cents |

**Money:** integer **cents** only; no `currency` field.

## Digital keys

| Order **`status`** | **`keys` on line** |
| --- | --- |
| **`fulfilled`** | **`keys`:** **`string[]`** — one code per unit (**OK-1**, ADR-0159) |
| **Any other** | **Omit** **`keys`** on each line (no `null`, no `[]`) |

- Decrypt **only after** ownership authorization **and** **`fulfilled`** verification (ADR-0036, ADR-0044).
- **Never** expose keys on list (ADR-0006).

**Reveal UX:** API plaintext; SPA masks until click — [ADR-0160](./0160-order-key-reveal-ux.md).

**Related:** [ADR-0159](./0159-order-line-digital-keys-wire-shape.md), [ADR-0160](./0160-order-key-reveal-ux.md), [ADR-0161](./0161-order-detail-payment-fulfillment-status.md), [ADR-0102](./0102-orders-list-and-detail-routes.md), [ADR-0032](./0032-order-line-snapshots.md), [ADR-0156](./0156-order-list-summary-schema.md).