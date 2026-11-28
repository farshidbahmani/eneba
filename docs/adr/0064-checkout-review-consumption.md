# Checkout review consumption (after TX1)

**Status:** accepted (2026-11-25)  
**Phase:** 4 Architecture

**Decision — Option C:**

- Review **reusable** while **TX1 has not committed** (order create failures roll back → review still valid until expiry).
- On **successful TX1 commit**: mark review **consumed**, set **`consumed_at`**, **`order_id`**.
- Consumption + order create + line snapshots + reservations **atomic** in **one PostgreSQL transaction** (TX1).
- TX1 rollback → review **unconsumed**.
- Reuse of **consumed** `reviewId` → **HTTP 409** Problem Details.
- New order after consume requires **fresh** `checkout/review` + new id.

**409 `type`:** consumed → **`/problems/order/review-consumed`**; drift → **`/problems/order/review-drift`** — [ADR-0165](./0165-checkout-409-problem-types.md).

**Trade-offs:**

| Topic | Implication |
| --- | --- |
| vs single-use at POST | Better UX on transient TX failure |
| Atomic link | order_id FK on review row in same TX1 |