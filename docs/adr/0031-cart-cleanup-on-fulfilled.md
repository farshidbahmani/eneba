# Cart cleanup on fulfilled orders

**Status:** accepted (2026-11-25)

**Context:** Multi-line cart (PR-005); fulfillment terminal status (ADR-0027); server-side cart.

**Decision — on transition to `fulfilled`:**

- Update buyer **cart on server** (not frontend-dependent).
- For each **fulfilled order line**, find cart line with same **offer ID**.
- **Subtract** purchased quantity from cart line quantity.
- **Remove** cart line only if remaining quantity **≤ 0**.
- **Preserve** unrelated lines and partial quantities.
- **Do not** clear entire cart.
- **Idempotent** with duplicate webhook processing (safe if already subtracted).

**Cart during pending payment:** ADR-0034.

**OPEN:**
- Whether subtract runs once per order line idempotency key
- Guest cart after checkout started as logged-in buyer

**Trade-offs:**

| Topic | Implication |
| --- | --- |
| Partial cart | Buyer can keep shopping other items |
| Match by offer | Re-buy same offer after partial purchase |
| vs clear all | Avoids losing unrelated items |