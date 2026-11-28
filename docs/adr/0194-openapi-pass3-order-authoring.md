# OpenAPI pass 3 — Order module

**Status:** accepted (2026-11-26)  
**Phase:** 6 Specifications

**Context:** Authoring order ADR-0090; module scope ADR-0110; cart ADR-0101; checkout ADR-0094, ADR-0119; orders ADR-0102; pass 2 ADR-0193.

**Decision — pattern:** **AE-6c** — author **`docs/api/v1/order.yaml`** and expand **`_components.yaml`** for **O-Y** operations (cart, checkout, orders). **Exclude** PaymentIntent (**ADR-0109** → `payment.yaml` pass **AE-6d**).

---

## Artifacts

| Path | Role |
| --- | --- |
| [`docs/api/v1/order.yaml`](../api/v1/order.yaml) | Eight operations (ADR-0110) |
| [`docs/api/v1/_components.yaml`](../api/v1/_components.yaml) | Cart, checkout, order list/detail schemas (ADR-0156, ADR-0158, ADR-0164) |
| [`docs/api/openapi.root.yaml`](../api/openapi.root.yaml) | Composition **`$ref`s** for Order paths |

## `operationId`s

| `operationId` | HTTP |
| --- | --- |
| `order_cart_get` | `GET /api/v1/cart` |
| `order_cart_lines_create` | `POST /api/v1/cart/lines` |
| `order_cart_line_update` | `PATCH /api/v1/cart/lines/{offerId}` |
| `order_cart_line_delete` | `DELETE /api/v1/cart/lines/{offerId}` |
| `order_checkout_reviews_create` | `POST /api/v1/checkout/reviews` |
| `order_checkout_review_commit` | `POST /api/v1/checkout/reviews/{reviewId}/commit` |
| `order_orders_list` | `GET /api/v1/orders` |
| `order_order_get` | `GET /api/v1/orders/{orderId}` |

Checkout IDs per **CK-1** (ADR-0119).

## Contract rules

- Cart mutations + checkout **POST**s require **`CsrfHeader`** (ADR-0043).
- Cart line ops return **`CartResponse`**; **201** on review create and **commit** (ADR-0094 commit status **decided 201** for order create).
- Checkout **409** → **`/problems/order/review-drift`** (+ optional **`checkoutConflicts`**) or **`/problems/order/review-consumed`** (ADR-0165).
- Orders list/detail → **401** when unauthenticated; detail **404** cross-owner (ADR-0044).
- List pagination **limit** default/max **20** (ADR-0136).

**Next pass:** **`payment.yaml`** — `POST /orders/{orderId}/payment-intents` only (ADR-0112).

**Related:** [ADR-0110](./0110-order-openapi-module-scope.md), [ADR-0193](./0193-openapi-pass2-identity-authoring.md), [ADR-0109](./0109-payment-intents-openapi-module.md).