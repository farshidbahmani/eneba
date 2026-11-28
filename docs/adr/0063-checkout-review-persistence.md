# Checkout review snapshot persistence

**Status:** accepted (2026-11-25)  
**Phase:** 4 Architecture

**Context:** Review flow ADR-0024; drift ADR-0025; Order context owns checkout.

**Decision — Option A:** PostgreSQL table, **Order** context ownership.

**Stored fields:**

- Unpredictable **review id** (CSPRNG **UUIDv4** or equivalent)
- **Buyer/session ownership** reference (server-derived; **never** client-trusted)
- Authoritative **snapshot JSON** + **snapshot hash**
- **Created** timestamp, **`expires_at`** (15 min ADR-0025)

**Behavior:**

- `checkout/review`: **read-only** pricing/stock; **persist** snapshot row; **no** reservation, **no** PI.
- `POST /orders`: lookup scoped to **current buyer or anonymous session**; reject **missing/expired** review.
- Revalidate snapshot vs live DB (prices, qty, offer/product ids, availability).
- Drift → **409** + **`checkoutConflicts`** (ADR-0055).
- Reservation + order create only in **`POST /orders`** (ADR-0022).

**Housekeeping:**

- Expired rows may be **purged periodically**; correctness **not** dependent on purge timing.

**Excluded:**

- Redis
- Stateless signed-token-only reviews

**OPEN:**

- Table name, JSON schema for snapshot
- Consumption after TX1 commit: ADR-0064