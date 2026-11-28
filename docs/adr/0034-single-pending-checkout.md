# One pending payment checkout per buyer

**Status:** accepted (2026-11-25)

**Context:** Cart cleanup (ADR-0031); `pending_payment` (ADR-0028); concurrent checkout races.

**Decision:**

- Buyer may **add, update, remove, view** cart lines while any order is **`pending_payment`**.
- Buyer may continue **browsing** and editing cart.
- **`POST /orders`** **rejected** while **any** order for that buyer is **`pending_payment`** (overlapping offers **not** required for block).
- Enforcement **server-side** and **atomic** (prevent parallel creates).
- Error is **clear and actionable**: pending payment exists — complete, cancel, or wait for **terminal** status.
- After existing order reaches **any terminal** status, new checkout allowed.
- Cart edits must **not** change existing order lines, **reserved keys**, or order **payment amount**.
- Cart cleanup on **`fulfilled`** unchanged (ADR-0031).

**Scope:**

- **Per buyer**, not global.

**OPEN:**

- HTTP status code (409 vs 422)
- Whether buyer can cancel PI from UI → Stripe `canceled` (ADR-0026)
- Link to pending order ID in error payload

**Trade-offs:**

| Topic | Implication |
| --- | --- |
| vs block cart | Better UX; simpler than locking cart |
| vs overlap-only | Prevents double reservation locks |
| Stale cart while pending | New checkout waits; cart may drift until review |