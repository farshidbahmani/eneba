# Checkout flow: review → commit → pay

**Status:** accepted (2026-11-25)

**Context:** Price snapshot (ADR-0023), atomic reservation (ADR-0022), Stripe PI after order (ADR-0007), no silent charge mismatch.

**Decision — stages:**

| Stage | Behavior |
| --- | --- |
| **1. Review** | Read-only `checkout/review`: authoritative server prices, quantities, availability signals, line totals, order total. **No** order. **No** reservation. |
| **2. Buyer confirmation** | Buyer **explicitly** confirms reviewed total before create. |
| **3. Create order** | `POST /orders`: revalidate price + inventory; snapshot prices; **atomic** reserve all keys; create order + Stripe Payment Intent. All-or-nothing (ADR-0022). **No** auto-charge. |
| **4. Payment** | Frontend starts Stripe payment **only after** successful order + PI response. |

**Decision — drift between review and create:**

If **price** or **availability** changed between review and order creation:

- **Do not** silently proceed with different terms.
- Return a **clear** price/stock change response.
- Require **fresh review** and explicit buyer confirmation again.

**Decision — amount consistency:**

- Final **order total** and **Payment Intent amount** must **match exactly**.

**Drift detection:** ADR-0025 (`reviewId`, 15 min TTL, HTTP 409).

**OPEN:**

- 409 response schema details
- Whether `review` is callable for guest cart vs buyer-only
- Time-to-live coupling between review display and create (informal freshness)

**Trade-offs:**

| Topic | Implication |
| --- | --- |
| Two round trips | Extra API; stronger buyer trust |
| Revalidate on create | Review is hint; create is authoritative |
| UX | Show blocking modal on drift response |