# Payment failed and cancelled orders

**Status:** accepted (2026-11-25)

**Context:** Reservations active after order create (ADR-0019/0020). Terminal non-success before capture is not `inventory_conflict` (ADR-0021).

**Decision — statuses:**

- **`payment_failed`** and **`cancelled`** are **distinct** order statuses.
- Both appear in **buyer order history** (summary status field).

**Decision — on server-verified terminal payment failure:**

- Order → **`payment_failed`**
- **Immediately** release all **reserved** keys → **`available`**
- **No** refund (payment did not succeed / no capture)

**Decision — on confirmed payment cancellation:**

- Order → **`cancelled`**
- **Immediately** release reserved keys → **`available`**
- **No** refund required when nothing captured

**Decision — operational rules:**

- **Do not** wait for 20-minute reservation TTL when failure/cancel is **confirmed**
- Released keys are sellable again
- Handlers **idempotent**: duplicate/delayed events must **not** release **allocated** keys or corrupt **terminal** states

**Stripe mapping:** ADR-0033.

**OPEN:**
- Whether buyer-initiated abandon vs processor decline both map to `payment_failed` or split further
- Order list label copy for each status

**Trade-offs:**

| Topic | Implication |
| --- | --- |
| Immediate release | Better stock availability vs TTL wait |
| Separate statuses | Clearer history than single `cancelled` |
| vs `pending_payment` | Intermediate state until webhook confirms |