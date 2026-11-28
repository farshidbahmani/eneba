# Stripe webhook → order transitions (MVP)

**Status:** accepted (2026-11-25)

**Context:** Stripe Test Mode (ADR-0007). Order lifecycle ADRs 0021–0029. No new transitions without a new ADR.

**Decision — payment vs order status:**

- **Order status** and **payment/refund status** are **separate** concepts on order detail (ADR-0006).

**Decision — event mapping (from `pending_payment` unless noted):**

| Stripe event | Action |
| --- | --- |
| `payment_intent.succeeded` | Run fulfillment/allocation. → **`fulfilled`** only if all keys allocated. Else **`inventory_conflict`** or **`fulfillment_failed`** per ADRs 0021/0027. If order already **`expired`**, late success → **`inventory_conflict`**, **never** `fulfilled`. |
| `payment_intent.payment_failed` | → **`payment_failed`**; release all **reserved** keys |
| `payment_intent.canceled` | → **`cancelled`**; release all **reserved** keys |
| `payment_intent.processing` | Ack; **no** order status change; stay **`pending_payment`** |
| `payment_intent.requires_action` | Ack; **no** order status change; stay **`pending_payment`** |

**Decision — terminal orders:**

- Acknowledge and **ignore** events that would **overwrite** an existing **terminal** order status.
- **Never** downgrade **`fulfilled`** or overwrite refund-related payment data with **stale** events.
- Processing **idempotent** for duplicates and out-of-order delivery.

**Decision — refund webhooks:**

| Event | Action |
| --- | --- |
| `charge.refunded` | Update payment/refund **display and tracking** only |
| `refund.updated` | Same |

- **No** new order status in MVP from refund events.

**Reservation expiry:**

- Order → **`expired`** is driven by **reservation TTL** (ADR-0029), not listed Stripe events alone.

**OPEN:**

- Exact payment status enum values for UI
- Persistent event idempotency: ADR-0046
- Race: success webhook vs expiry job ordering

**Forbidden without new ADR:**

- Additional order transitions beyond this document and linked ADRs.