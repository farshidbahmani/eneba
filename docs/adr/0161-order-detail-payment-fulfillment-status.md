# `OrderDetail` payment and fulfillment status fields

**Status:** accepted (2026-11-25)  
**Phase:** 6 Specifications

**Context:** Order detail ADR-0158; list summary ADR-0156; lifecycle ADR-0028, ADR-0026, ADR-0027; Stripe ADR-0033.

**Decision — pattern:** **OP-2** — separate **`paymentStatus`** and **`fulfillmentStatus`** on **`OrderDetail`** only.

---

## Location

**`OrderDetail`** in **`_components.yaml`** — **not** on **`OrderSummary`** (ADR-0156).

**Additional required fields:**

| Field | Schema |
| --- | --- |
| **`paymentStatus`** | **`$ref: PaymentStatus`** |
| **`fulfillmentStatus`** | **`$ref: FulfillmentStatus`** |

Canonical **`status`** (**`OrderStatus`**) remains the **primary** buyer-facing lifecycle field.

## `PaymentStatus` (MVP enum)

| Value | Meaning |
| --- | --- |
| **`pending`** | Awaiting server-verified payment outcome |
| **`succeeded`** | Payment verified successful |
| **`failed`** | Payment failed (terminal) |
| **`cancelled`** | Payment cancelled / abandoned (terminal) |

## `FulfillmentStatus` (MVP enum)

| Value | Meaning |
| --- | --- |
| **`pending`** | Keys not yet delivered; allocation may be in progress |
| **`fulfilled`** | All units allocated; keys available on detail when **`order.status`** is **`fulfilled`** |
| **`failed`** | Fulfillment could not complete (e.g. **`fulfillment_failed`**, **`inventory_conflict`**) |
| **`not_applicable`** | No fulfillment attempted or relevant (e.g. **`payment_failed`**, **`cancelled`** before pay) |

## Consistency

- **`paymentStatus`**, **`fulfillmentStatus`**, and **`status`** **MUST** match the **normative mapping** below on every **`OrderDetail`** response.
- Illegal combinations are **bugs**, not alternate client-facing semantics.

**Decision — pattern:** **OM-1** — fixed **`OrderStatus`** → sub-status mapping.

### Normative mapping (MVP)

| **`status`** (`OrderStatus`) | **`paymentStatus`** | **`fulfillmentStatus`** | Notes |
| --- | --- | --- | --- |
| **`pending_payment`** | **`pending`** | **`pending`** | Reservation active; awaiting payment (ADR-0028) |
| **`fulfilled`** | **`succeeded`** | **`fulfilled`** | Keys on detail (ADR-0027) |
| **`payment_failed`** | **`failed`** | **`not_applicable`** | ADR-0026 |
| **`cancelled`** | **`cancelled`** | **`not_applicable`** | Buyer/system cancel before success (ADR-0026) |
| **`expired`** | **`cancelled`** | **`not_applicable`** | TTL expiry; payment not completed; PI cancel attempted (ADR-0029) |
| **`inventory_conflict`** | **`succeeded`** | **`failed`** | Paid; keys unavailable (ADR-0021) |
| **`fulfillment_failed`** | **`succeeded`** | **`failed`** | Paid; allocation failure (ADR-0027) |

- **`expired`**: **`paymentStatus` `cancelled`** reflects **non-success** and server-side PI cancellation, while **`status`** remains **`expired`** (distinct from buyer **`cancelled`**).
- Use this table in **OpenAPI examples** and **acceptance criteria** references.

**Related:** [ADR-0158](./0158-order-detail-response-schema.md), [ADR-0156](./0156-order-list-summary-schema.md), [ADR-0028](./0028-pending-payment-status.md), [ADR-0029](./0029-reservation-expired-order.md), [ADR-0021](./0021-inventory-conflict-and-refund.md), [ADR-0027](./0027-fulfilled-and-fulfillment-failed.md).