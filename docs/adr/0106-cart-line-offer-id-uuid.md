# Cart line identity: `offerId` (UUID v4)

**Status:** accepted (2026-11-25)  
**Phase:** 6 Specifications

**Context:** Cart routes ADR-0101; one line per offer ADR-0004; cart validation ADR-0035; no client owner ids ADR-0057.

**Decision — pattern:** **L-B** — cart line mutations keyed by **`offerId`** in the path.

---

## `offerId` rules

- **`offerId`** — **UUID v4** per [ADR-0107](./0107-public-api-uuid-v4-ids.md).
- Persistence **may** use separate internal surrogate keys; **wire format** for offers is **UUID only** — no auto-increment ids exposed.
- Paths (ADR-0101):
  - **`PATCH /api/v1/cart/lines/{offerId}`**
  - **`DELETE /api/v1/cart/lines/{offerId}`**

## Cart invariants

- **At most one cart line per Offer** per cart.
- **Do not** treat UUID unpredictability as **authorization**; every cart operation must:
  - resolve cart from **server session** / authenticated buyer (ADR-0101);
  - verify the **Offer** is valid for the operation in the **current cart context**;
  - enforce ownership, qty, stock, and availability rules (ADR-0004, ADR-0035, ADR-0030).

**OPEN:**

- Stale-line flags in cart response (ADR-0035)
- Whether `POST /cart/lines` returns created line or full cart

**Related:** [ADR-0101](./0101-cart-http-routes.md).