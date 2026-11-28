# Checkout HTTP 409 Problem `type` values

**Status:** accepted (2026-11-25)  
**Phase:** 6 Specifications

**Context:** Review drift ADR-0025; review consumption ADR-0064; conflicts ADR-0164; Problem registry ADR-0139, ADR-0086.

**Decision — pattern:** **CT-2** — **two** canonical relative **`type`** paths.

---

## Registry

| Relative `type` | HTTP | When | Extensions |
| --- | ---: | --- | --- |
| **`/problems/order/review-drift`** | **409** | Review **missing**, **expired**, or **terms mismatch** at order create (ADR-0025) | Include **`checkoutConflicts`** when line-level price/stock/qty drift is known (ADR-0164); omit when not applicable |
| **`/problems/order/review-consumed`** | **409** | Reuse of **already consumed** **`reviewId`** (ADR-0064) | **Do not** include **`checkoutConflicts`** |

## Rules

- Document both in **OpenAPI** on relevant checkout/order operations.
- Resolve to **absolute HTTPS** URIs at runtime (ADR-0086).
- **`detail`** / **`title`** may vary; **`type`** is the stable client discriminator.

**Related:** [ADR-0164](./0164-checkout-conflicts-schema.md), [ADR-0064](./0064-checkout-review-consumption.md), [ADR-0025](./0025-checkout-review-id-and-drift.md), [ADR-0139](./0139-validation-problem-type-registry.md).