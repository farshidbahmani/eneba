# Order price snapshot at creation

**Status:** accepted (2026-11-25)

**Context:** EUR minor units (ADR-0009); server authority; Stripe Payment Intent must match order total (ADR-0007).

**Decision:**

- For each cart line at **order creation**, load current **`priceCents`** from the database (**offer**).
- **Never** trust prices or totals from the frontend.
- **Snapshot** unit price on each **order line** at creation.
- Compute line totals and **order total** on the backend using **integer cents**.
- **Stripe Payment Intent amount** must **exactly** match the persisted **order total**.
- Later offer price changes **do not** mutate existing orders.
- **Order history** shows snapshot prices.

**Buyer fairness (confirmed intent):**

- **Do not** silently charge a different amount than the buyer accepted at **final checkout confirmation** (exact UX enforcement **OPEN** with cart refresh decisions).

**OPEN:**

- Cart validation / refresh endpoint vs refresh only at checkout
- How to notify buyers when cart prices drift before confirmation
- Line presentation snapshots: ADR-0032

**Trade-offs:**

| Topic | Implication |
| --- | --- |
| Snapshot at create | Cart may show stale prices until pre-checkout refresh |
| PI amount immutable | Re-checkout required if offers change before create |
| Multi-line | Total = sum of snapshotted lines at create time |