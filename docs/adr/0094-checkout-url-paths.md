# Checkout URL paths and commit semantics

**Status:** accepted (2026-11-25)  
**Phase:** 6 Specifications

**Context:** Path conventions ADR-0093; checkout flow ADR-0024; review/consumption ADR-0025, ADR-0063, ADR-0064; atomic order ADR-0022; transactions ADR-0054.

**Decision — pattern:** **C1** — dedicated **`checkout`** namespace.

---

## Routes (application API)

| Method | Path | Role |
| --- | --- | --- |
| **POST** | `/api/v1/checkout/reviews` | Create authoritative **read-only** checkout review; return `reviewId`, snapshot, expiry (ADR-0025). **No** order. **No** reservation. |
| **POST** | `/api/v1/checkout/reviews/{reviewId}/commit` | Buyer **explicitly commits** reviewed terms: **atomic** order creation + inventory reservation + **consume** review (ADR-0064). **No** payment. |
| **POST** | `/api/v1/orders` | **Not** a second public order-creation operation in MVP. Order creation HTTP is **`commit` only** (ADR-0022 behavior on **commit**, not a competing `POST /orders`). |

**Parameter:** `{reviewId}` — **UUID** (ADR-0093).

---

## Commit behavior (must match frozen commerce ADRs)

On **successful** `commit`:

- Create order in **`pending_payment`** (ADR-0028).
- **Consume** the checkout review (ADR-0064).
- **Reserve** all required keys **atomically**, all-or-nothing (ADR-0022).
- **Do not** initiate or **confirm** payment.
- **Payment** is a **separate subsequent** client step (Payment module — PI URL **OPEN**).

On **expired**, **consumed**, **invalid**, or **drifted** review:

- Follow existing **409** / error rules (ADR-0025, ADR-0064); **`checkoutConflicts`** — [ADR-0164](./0164-checkout-conflicts-schema.md).

**Do not** add a second confirmation mechanism that duplicates **`commit`**.

---

## Architecture alignment notes

- ADR-0024 stage “create order” is realized at HTTP by **`commit`**, not `POST /api/v1/orders`.
- ADR-0034 “reject second **POST /orders**” applies to **order creation attempts** → rate-limit/guard **`commit`** (and any retry of it) equivalently.
- ADR-0054 **TX1** maps to **`commit`**; PaymentIntent HTTP step — [ADR-0095](./0095-payment-intent-create-endpoint.md). TX2/TX3 wiring at implementation — **OPEN**.

**OPEN:**

- HTTP status for **`commit`** (**201** vs **200**)
- `operationId`s (e.g. `order_checkout_reviews_create`, `order_checkout_review_commit` — compound naming **OPEN** per ADR-0092)
- Whether **`POST /checkout/reviews`** requires authenticated buyer only (ADR-0024 **OPEN** guest)

**Related:** [ADR-0093](./0093-rest-url-path-conventions.md), [ADR-0091](./0091-openapi-operation-action-verbs.md).