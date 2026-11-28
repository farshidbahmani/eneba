# Reservation expiry (`expired` order status)

**Status:** accepted (2026-11-25)

**Context:** 20-minute reservation TTL (ADR-0019). Order starts `pending_payment` (ADR-0028). Late payment → `inventory_conflict` (ADR-0021).

**Decision — on reservation TTL expiry:**

When **20 minutes** pass, order is still **`pending_payment`**, and payment has **not** succeeded:

- Order → terminal **`expired`**
- **`expired`** visible on order **list** and **detail**
- **Immediately** release all keys reserved by that order → **`available`**
- **Attempt** to cancel associated Stripe Payment Intent **server-side** when possible
- **`expired`** is **distinct** from buyer-initiated **`cancelled`**
- **Never** allocate or deliver keys for **`expired`** orders
- Expiration processing **idempotent**

**Decision — late payment after `expired`:**

- If Stripe later reports **success** but keys are no longer available → **`inventory_conflict`** + refund flow (ADR-0021)
- Handlers must not treat **`expired`** as fulfillable

**OPEN:**

- Expiry scheduler (cron, messenger, DB polling)
- Stripe PI cancel API failures and retries
- Late webhook vs expiry race (ordering)

**Trade-offs:**

| Topic | Implication |
| --- | --- |
| Third terminal non-success | `cancelled`, `payment_failed`, `expired` all visible |
| Auto-cancel PI | Reduces orphan intents; Stripe errors **OPEN** |
| Buyer UX | Clear “checkout timed out” vs “you cancelled” |