# Order line digital keys wire shape

**Status:** accepted (2026-11-25)  
**Phase:** 6 Specifications

**Context:** Order detail ADR-0158; key access ADR-0006; encryption ADR-0036; authorization ADR-0044.

**Decision — pattern:** **OK-1** — **`keys: string[]`** on each **`OrderLine`** when keys are returned.

---

## When present

Only when **`order.status`** is **`fulfilled`** and the buyer is **authorized** (ADR-0158):

| Property | Type | Rule |
| --- | --- | --- |
| **`keys`** | **array of string** | One **decrypted** redemption code **per purchased unit** on that line, **stable order** (e.g. allocation order) |

## When absent

- For **non-fulfilled** orders: **omit** **`keys`** on every line (no `null`, no empty array).

## Rules

- Plaintext game-key strings only — no wrapper objects in MVP; SPA masks in UI — [ADR-0160](./0160-order-key-reveal-ux.md).
- Decrypt **only** after ownership + **`fulfilled`** checks (ADR-0036).
- **Never** on order **list** (ADR-0006).

**Related:** [ADR-0158](./0158-order-detail-response-schema.md), [ADR-0006](./0006-order-history-and-key-access.md).