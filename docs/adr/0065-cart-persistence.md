# Cart persistence (PostgreSQL)

**Status:** accepted (2026-11-25)  
**Phase:** 4 Architecture

**Decision — Option A:**

- **Order** context persists **guest and buyer** carts in **PostgreSQL**.
- Owner key: **authenticated buyer id** or **anonymous Symfony session id** (server-derived only, ADR-0041).
- Cart mutations **transactional** per request.
- Login/register merge ADR-0030; guest rows **re-keyed or removed** after merge; **no** double merge (idempotent).

**Guest cart retention:**

- Expire after **7 days** inactivity from **`updated_at`** or **`last_activity_at`**.
- **Scheduled cleanup** deletes expired **guest** carts/lines only.
- **Never** delete **authenticated buyer** carts via this job.
- **Never** delete carts tied to **active checkout** or **existing orders** (policy **OPEN** definition: e.g. pending_payment order exists).
- Expiration is **storage cleanup only** — no effect on orders, payments, or reservations.
- Cleanup **idempotent**, safe with concurrent mutations and login merges.

**Excluded:**

- Redis cart store
- Session-serialized-only carts

**OPEN:**

- Messenger/async schedule for cleanup (ADR-0052 future async)
- Exact “active checkout” exclusion rule SQL