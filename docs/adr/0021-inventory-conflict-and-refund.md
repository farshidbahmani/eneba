# Inventory conflict after late payment

**Status:** accepted (2026-11-25)

**Context:** ADR-0019/0020: reservation TTL 20m, specific key rows, no silent replacement on late payment success.

**Decision — trigger:**

Server-verified **payment succeeded** but reserved keys are **no longer available** (e.g. reservation **expired** and keys sold elsewhere). Distinct from **`fulfillment_failed`** (ADR-0027): unexpected allocation failure while reservation should still be valid.

**Decision — actions:**

| Step | Behavior |
| --- | --- |
| Order status | → **`inventory_conflict`** |
| Refund | **Automatic full refund** via Stripe Test Mode |
| Allocation | **No** substitute keys; **no** digital key delivery |
| Buyer UX | Clear message: payment succeeded, inventory could not be fulfilled, refund **initiated** |
| Audit | Retain order and payment records |

**OPEN:**

- Refund idempotency and webhook retry interaction
- Retry if refund API fails (messaging, `refund_pending` state)
- Exact buyer-facing copy and channels
- **Partial multi-line orders** when only some lines conflict (separate decision)

**Trade-offs:**

| Topic | Implication |
| --- | --- |
| Full refund on any conflict | Simple MVP; partial fulfillment deferred |
| `inventory_conflict` | Distinct from `payment_failed`, `cancelled` |
| Tests | Time-shifted or forced expiry + webhook success path |