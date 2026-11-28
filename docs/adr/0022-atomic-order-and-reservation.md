# Atomic all-or-nothing order creation

**Status:** accepted (2026-11-25)

**Context:** Multi-line cart (PR-005); per-line key reservation (ADR-0020) on order + Payment Intent creation.

**Decision:**

1. **Validate** stock for **every** cart line before reserving.
2. **Reserve** full requested quantity for **every** line (specific key rows).
3. If **any** line has insufficient stock → **reject entire** order creation.
4. **No** order row created; **no** keys left in `reserved` (rolled back).
5. Order creation + all reservations are **one atomic** unit of work.
6. Return a **clear error** identifying the **failing line**; buyer updates cart and retries.
7. **Partial orders** and **automatic cart reduction** are **OUT of MVP**.

**OPEN:**

- Transaction boundaries, locking (architecture)
- Mapping cart lines to error codes / field errors for API
- Interaction with guest→buyer cart merge before checkout

**Trade-offs:**

| Topic | Implication |
| --- | --- |
| All-or-nothing | Simpler fulfillment and payment totals; stricter UX |
| vs Eneba | Some marketplaces split; acceptable for assignment depth |
| Concurrency | Single transaction per checkout attempt reduces orphan reserves |