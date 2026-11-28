# Key reservation and allocation (payment timing)

**Status:** accepted (2026-11-25)

**Context:** Phase 2 functional rules. Payment is Stripe Test Mode with authoritative webhooks (ADR-0007). No keys before verified success (PR-005, ADR-0006). Concurrency scenario ADR-0016.

**Decision — pattern:** **Option D** — reserve on order creation with **TTL 20 minutes**; allocate only after **server-verified payment success**.

| Event | Behavior |
| --- | --- |
| **Order created** + Payment Intent initiated | **Reserve** required key quantity for each order line |
| While reserved | Keys are **unavailable** to other buyers |
| **Reservation TTL** | **20 minutes** (implementation mechanism **OPEN** — e.g. scheduled job, DB expiry, messaging) |
| **Payment succeeded** (verified) | **Permanently allocate** specific keys to the order; eligible for delivery |
| **Payment failed / canceled** (confirmed) | **Release** reservation |
| **Reservation expired** | **Release** keys back to sellable pool |
| **Webhooks** | Idempotent; **never** duplicate allocation |
| **Delivery** | **Never** before server-verified payment success |

**Decision — late payment after expiry (inventory conflict):**

If payment is reported **succeeded** after reservation **expired** and keys were **already sold** elsewhere:

- **Do not** allocate unavailable keys or deliver keys.
- Detect conflict and move order into an explicit **exception / recovery** flow.

**OPEN (subsequent Phase 2):**

- Late successful payment handling (buyer messaging, automatic Stripe refund, order status)
- Stripe cancel vs timeout interaction
- Webhook retry semantics beyond idempotent allocate
- Recovery/refund policy
- Specific key row binding: **ADR-0020**
- Exact order / payment / fulfillment state names and transitions

**Trade-offs:**

| Topic | Implication |
| --- | --- |
| 20 min TTL | Balances checkout UX vs inventory lock; tunable later via new ADR only if explicit |
| Exception path | Required for correctness; must be testable and visible in order history |
| Cart without reserve | Stock checks at checkout creation still required; cart add does not reserve |
| Listing stock | Sellable = keys not allocated and not actively reserved (exact formula **OPEN** until key binding decided) |