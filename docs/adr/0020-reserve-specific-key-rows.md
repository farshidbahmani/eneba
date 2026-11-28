# Reserve specific digital key rows

**Status:** accepted (2026-11-25)

**Context:** ADR-0019 reserves on order creation with 20-minute TTL. Concurrency acceptance (ADR-0016) requires unambiguous per-key lifecycle.

**Decision:**

On order creation (Payment Intent initiated), for each order line:

1. **Select** specific **available** key rows for that offer (quantity required).
2. **Atomically** transition those rows **`available` → `reserved`**, linked to **order / order line**.
3. On **server-verified payment success**: transition the **same** reserved rows **`reserved` → `allocated`** (no substitute keys).
4. On **payment failure**, **cancellation**, or **reservation expiry**: release **those exact rows** back to **`available`**, only if not already **allocated**.
5. **Late payment after expiry:** if reserved keys were released and sold elsewhere, **do not** silently pick replacement keys; trigger **exception / recovery** (ADR-0019).
6. **Concurrency:** database-level protection so one key cannot be **reserved** or **allocated** to multiple orders (locking strategy **OPEN** in architecture phase).

**Key row states (MVP):**

| State | Meaning |
| --- | --- |
| `available` | Sellable; eligible for new reservation |
| `reserved` | Held for an order until pay, cancel, fail, or TTL |
| `allocated` | Sold to an order; not sellable |

**OPEN:**

- Transaction boundaries (per line vs per order)
- Locking strategy: ADR-0053 (`FOR UPDATE SKIP LOCKED`, READ COMMITTED)
- Partial reservation failure (insufficient keys mid-checkout)

**Trade-offs:**

| Topic | Implication |
| --- | --- |
| Explicit binding | Clear audit trail; supports race integration test |
| Fragmentation | Many short-lived reserved rows on abandoned checkouts |
| Offer stock display | Sellable count = keys in `available` only |