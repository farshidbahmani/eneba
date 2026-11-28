# Fulfilled and fulfillment_failed

**Status:** accepted (2026-11-25)

**Context:** Keys allocated on verified success (ADR-0019/0020). Order history (ADR-0006). Distinct from `inventory_conflict` (late payment, ADR-0021).

**Decision — success:**

- Terminal success status: **`fulfilled`**.
- Transition to **`fulfilled`** only when:
  1. Payment is **server-verified successful**, and
  2. All reserved keys are **permanently allocated** to the order.
- **`fulfilled`** orders show keys on **order detail** only (ADR-0006); **never** on list.
- Order list displays **`fulfilled`** as the successful status.
- Webhook + allocation handling is **idempotent**.

**Decision — `fulfillment_failed` (unexpected allocation failure after payment success):**

Different from **`inventory_conflict`** (reserved keys no longer available due to expiry/resale):

| Status | Typical cause |
| --- | --- |
| `inventory_conflict` | Payment succeeded **after** reservation expiry / keys sold elsewhere |
| `fulfillment_failed` | Payment succeeded but **allocation** could not complete while reservation still valid (bug, DB conflict, partial system failure) |

For **`fulfillment_failed`**:

- **No** keys exposed or delivered
- **Automatic full refund** (Stripe Test Mode)
- Preserve order and payment records for audit
- Refund retry / idempotency **OPEN**

- Payment vs fulfillment on detail: **`paymentStatus`** / **`fulfillmentStatus`** — [ADR-0161](./0161-order-detail-payment-fulfillment-status.md).

**OPEN:**

- Intermediate `pending_payment` (recommended between create and terminal)

**Trade-offs:**

| Topic | Implication |
| --- | --- |
| Single success status | Simple buyer mental model |
| Two failure-with-refund paths | Tests must cover both `inventory_conflict` and `fulfillment_failed` |
| Immediate keys | Sync allocate in webhook handler or short async window **OPEN** |