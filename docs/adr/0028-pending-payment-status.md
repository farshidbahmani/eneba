# Pending payment order status

**Status:** accepted (2026-11-25)

**Context:** Order created with reservation + Payment Intent (ADR-0024). Terminal outcomes defined in ADRs 0021, 0026, 0027.

**Decision:**

- Successfully created order starts as **`pending_payment`**.
- Remains until **server-verified** terminal outcome.
- **`pending_payment`** visible on **order list** and **order detail**.
- **No** digital key access while `pending_payment`.
- Valid terminal statuses:
  - `fulfilled`
  - `payment_failed`
  - `cancelled`
  - `expired` (reservation TTL — ADR-0029)
  - `inventory_conflict`
  - `fulfillment_failed`

**Decision — webhook idempotency:**

- Do **not** overwrite an established **terminal** state with **stale** events.

**Stripe mapping:** ADR-0033.

**OPEN:**

- Full transition matrix beyond webhook + expiry paths (e.g. illegal transitions)
- Reservation expiry while still `pending_payment` (release keys + order status?)

**Trade-offs:**

| Topic | Implication |
| --- | --- |
| Visible pending | Buyer sees in-flight checkouts in history |
| Resume pay | UI may allow retry pay on same PI while pending **OPEN** |
| Expiry + pending | Need rule if TTL fires before payment terminal event |