# Review ID, snapshot, and drift detection

**Status:** accepted (2026-11-25)

**Context:** Checkout review → commit → pay (ADR-0024). No silent term changes. Review TTL **independent** of 20-minute reservation TTL (ADR-0019).

**Decision:**

- `checkout/review` returns **`reviewId`** + **snapshot hash** (exact hash algorithm **OPEN**).
- Backend stores **authoritative review snapshot** for **15 minutes**.
- `POST /orders` requires valid, **unexpired** `reviewId`.
- Before order create, compare **current database state** to stored snapshot:
  - Offer IDs
  - Product / offer identity
  - Quantities
  - Unit prices
  - Line totals and order total
  - Inventory availability (for requested quantities)
- If review **missing**, **expired**, or **mismatched** → **reject** order creation.
- Respond with **HTTP 409 Conflict** and **`checkoutConflicts`** — [ADR-0164](./0164-checkout-conflicts-schema.md).
- Buyer must run **fresh review** and **explicit confirmation** before retry.
- **Never** silently create an order on changed terms.

**Persistence:** ADR-0063 (PostgreSQL, Order context).

**OPEN:**
- Guest vs buyer binding of `reviewId`
- Whether hash covers cart identity + buyer session

**Trade-offs:**

| Topic | Implication |
| --- | --- |
| 15 min review TTL | Shorter than 20 min reservation; buyer may need new review before create |
| 409 UX | Frontend returns to review step with diff |
| Double validation | Snapshot check + live DB at create (redundant safety) |