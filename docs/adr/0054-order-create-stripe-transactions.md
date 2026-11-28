# Order create: DB transactions vs Stripe

**Status:** accepted (2026-11-25)  
**Phase:** 4 Architecture

**Context:** No external I/O during inventory locks ADR-0053; PI amount = order total ADR-0023; idempotency ADR-0046.

**Decision — `POST /orders` flow (Option A):**

**TX1 — order + reservation (single DB transaction):**

- Validate confirmed checkout review (`reviewId` / snapshot ADR-0025).
- Create order **`pending_payment`**.
- Persist line **snapshots** and prices.
- **Reserve** all keys (all-or-nothing ADR-0022).
- **Commit**; release DB locks.

**Stripe (no open DB transaction):**

- Create Payment Intent from persisted order total.
- **Stripe Idempotency-Key** derived from **order id** (prevent duplicate PIs on retry).
- **Never** hold inventory locks during this call.

**TX2 — persist PI reference:**

- Store `payment_intent_id` on order.
- Safe under duplicate/concurrent requests.

**Compensation — definitive PI create failure (TX3):**

- Order → **`payment_failed`** (not `cancelled`).
- Release all reserved keys for order.
- **Idempotent** compensation.
- Buyer-facing message **without** Stripe internals.

**Ambiguous failure / timeout:**

- **Not** definitive failure; **reconcile/retry** with same Stripe Idempotency-Key **before** compensating.

**Late success / terminal orders:**

- Webhooks follow ADR-0033/0029/0021; **never** blindly overwrite terminal status.

**OPEN:**

- Bounded Stripe retry limits/backoff
- Exact idempotency key format
- TX2 failure if order has PI in Stripe but DB not updated (reconciliation job)

**Trade-offs:**

| Topic | Implication |
| --- | --- |
| Split TX | Keys reserved before PI exists; compensation required |
| Order id as idempotency | Stripe dedupes PI create |
| payment_failed vs cancelled | Distinguishes Stripe setup failure from user cancel |