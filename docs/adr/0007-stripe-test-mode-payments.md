# Payment: Stripe Test Mode

**Status:** accepted (2026-11-25)

**Context:** Assignment allows simulated payment or provider test mode; no real money. Team wants demonstrable payment lifecycle quality aligned with checkout/inventory depth.

**Decision:**

- Use **Stripe Test Mode** only (test API keys; no live charges).
- **Stripe Payment Intents** for checkout payment flow.
- **Webhooks** for authoritative payment outcomes (success, failure, cancel).
- **Server-side** verification of payment state before completing orders or delivering keys.
- **Webhook signature verification** on every webhook request.
- **Idempotent** handling for payment operations and webhook processing.
- Handle **succeeded**, **failed**, and **canceled** (and related) outcomes safely.
- Coordinate payment confirmation with **order status** and **digital key fulfillment** without trusting the frontend.
- Guard against **duplicate** and **out-of-order** webhook delivery.

**Testing constraint:**

- Automated backend tests must **not depend on live Stripe** during CI. Use documented test doubles (e.g. Stripe mock/fixture HTTP layer, recorded webhook payloads, or Stripe’s test harness only in optional integration jobs). **OPEN:** exact approach in Phase 2 / testing strategy.

**OPEN (Phase 2):**

- Payment and order **state machine** definitions and transitions
- Retry and reconciliation strategy for stuck intents
- Fulfillment timing (allocate keys on webhook vs on synchronous confirm)
- Frontend Stripe.js vs server-only redirect — **OPEN**

**Trade-offs:**

| Topic | Implication |
| --- | --- |
| Webhooks required for demo | Deployed URL must receive webhooks (Stripe CLI tunnel locally; public URL in prod/staging) |
| Idempotency keys | Store Stripe event IDs or idempotency keys to dedupe webhooks |
| Key delivery | Must not release keys on client “success” alone; webhook or server-confirmed intent status |
| Assignment time | More integration surface than internal simulator; justified by **E-DEPTH** and security story |
| CI | Contract tests with faked Stripe HTTP; optional nightly/e2e with test keys if needed |