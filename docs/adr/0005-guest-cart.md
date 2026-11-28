# Guest cart and post-login merge

**Status:** accepted (2026-11-25)

**Context:** Assignment allows guest browsing; checkout and order history require sign-in (F-AUTH). Buyers should not lose cart items when they authenticate.

**Decision:**

- **Guests** may add offers to a **cart** while browsing (no sign-in required).
- Guest cart is keyed by **anonymous Symfony session** (ADR-0041).
- **Checkout** and **order history** require authentication.
- On **login or registration**, the guest cart is **merged** into the buyer’s account cart.

**Merge rules:** ADR-0030.

**OPEN (deferred):**

- Behavior when prices or stock changed while guest
- Persistence TTL, logout behavior, cross-device
- Authoritative cart storage (server vs client)

**Trade-offs:**

| Topic | Implication |
| --- | --- |
| Guest cart without reservation | Stock/qty validated at merge and again at checkout; aligns with OPEN inventory lifecycle |
| Merge complexity | Must not bypass PR-005 quantity/stock rules or create duplicate lines without explicit rules |
| Security | Guest cart ID must not allow reading another user’s cart; account cart must be buyer-scoped |
| Eneba parity | Common marketplace pattern; supports browse → login → checkout demo |