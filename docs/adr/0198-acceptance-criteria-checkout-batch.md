# Acceptance criteria: F-CHECKOUT batch

**Status:** accepted (2026-11-26)  
**Phase:** 6 Specifications

**Context:** Order OpenAPI ADR-0194; Payment ADR-0195; checkout ADR-0094, ADR-0165; citations ADR-0182; auth batch ADR-0197; **AE-10**.

**Decision — pattern:** **AE-10** (checkout) — **`AC-048`…`AC-058`** cover **`F-CHECKOUT`** **`operationId`s** (cart → review → commit → PI; orders authz).

---

## Batch 9 scope

| `AC-###` | Kind | Summary |
| --- | --- | --- |
| **AC-048** | success | **`order_cart_get`** → **200**, **`CartResponse`** (`lines`, `subtotalCents`) |
| **AC-049** | success | **`order_cart_lines_create`** seeded in-stock **`offerId`** → **200** cart with line |
| **AC-050** | success | **`order_checkout_reviews_create`** non-empty cart → **201**, **`reviewId`**, **`totalCents`** |
| **AC-051** | success | **`order_checkout_review_commit`** valid **`reviewId`** → **201**, **`orderId`**, **`status: pending_payment`** |
| **AC-052** | success | **`payment_payment_intents_create`** own **`pending_payment`** order → **200**, **`paymentIntentId`**, **`clientSecret`** |
| **AC-053** | error | **`order_orders_list`** without session → **401**, **`/problems/identity/auth-failed`** |
| **AC-054** | error | **`order_order_get`** cross-owner **`orderId`** → **404**, **`/problems/not-found`** |
| **AC-055** | error | **`order_checkout_review_commit`** reused **`reviewId`** → **409**, **`/problems/order/review-consumed`** |
| **AC-056** | error | **`order_checkout_review_commit`** after cart drift → **409**, **`/problems/order/review-drift`** (**MAY** include **`checkoutConflicts`**) |
| **AC-057** | error | **`payment_payment_intents_create`** unknown **`orderId`** → **404**, **`/problems/not-found`** |
| **AC-058** | error | **`order_cart_line_delete`** malformed **`offerId`** → **422**, **`/problems/validation/invalid-uuid`** |

## Rules

- **AC-049**–**AC-052** assume authenticated buyer with valid CSRF unless testing authz errors.
- **AC-056:** drift scenario **MUST** change cart terms between **AC-050** and commit (price, qty, or availability per ADR-0164).
- End-to-end Stripe confirmation and key delivery remain **Gherkin / E2E OPEN** (not in this API batch).
- **`AC-059`** is the **next free** id.

**Related:** [ADR-0194](./0194-openapi-pass3-order-authoring.md), [ADR-0195](./0195-openapi-pass4-payment-authoring.md), [ADR-0165](./0165-checkout-409-problem-types.md).