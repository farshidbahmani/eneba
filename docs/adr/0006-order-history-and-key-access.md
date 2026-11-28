# Order history and digital key access

**Status:** accepted (2026-11-25)

**Context:** F-AUTH requires order history for signed-in buyers. Digital keys are sensitive; delivery security is a focus area.

**Decision — order history list (summary only):**

Wire fields on **`OrderSummary`** — [ADR-0156](./0156-order-list-summary-schema.md): **`placedAt`**, **`status`**, **`totalCents`**, **`lineCount`**, plus **`orderId`**.

**Decision — order detail page / endpoint:**

- Product title and edition (product variant)
- Seller and offer information
- Quantity and unit/line price
- Payment and fulfillment status
- Digital keys for purchased units (one key per unit)

**Decision — API security:**

- Digital keys **only** on the **authorized order-detail** endpoint for the **owning buyer**.
- Order **list** responses **must never** include key material (or partial keys).

- Fulfilled detail: per-line **`keys`** as **`string[]`** (one per unit) — [ADR-0159](./0159-order-line-digital-keys-wire-shape.md).

**Reveal UX (KR-3):** API returns full keys; SPA masks until explicit reveal — [ADR-0160](./0160-order-key-reveal-ux.md).

**OPEN:**
- Access auditing / logging
- Canonical definitions of order, payment, and fulfillment states (state machine)

**Trade-offs:**

| Topic | Implication |
| --- | --- |
| Split list vs detail | Two query shapes; list stays cache-friendly and low leakage risk |
| Edition on detail | Denormalized snapshot vs live product join — align with order immutability (**OPEN**) |
| Status fields | Separate payment vs fulfillment supports “paid but keys pending” if async ever added |
| Authorization | Buyer IDOR tests are mandatory; voters/guards on order detail |