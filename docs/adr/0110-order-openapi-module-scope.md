# Order OpenAPI module scope

**Status:** accepted (2026-11-25)  
**Phase:** 6 Specifications

**Context:** Modular OpenAPI ADR-0083; Order context ADR-0050; cart ADR-0101; checkout ADR-0094; orders ADR-0102; PaymentIntent ADR-0109.

**Decision — pattern:** **O-Y** — **`docs/api/v1/order.yaml`** is the **sole** v1 module for **Order-context** HTTP operations.

---

## Included in `order.yaml`

| Area | Routes (see ADRs) |
| --- | --- |
| **Cart** | `GET /api/v1/cart`, `POST/PATCH/DELETE /api/v1/cart/lines/...` (ADR-0101, ADR-0106) |
| **Checkout review** | `POST /api/v1/checkout/reviews`, `POST .../checkout/reviews/{reviewId}/commit` (ADR-0094) |
| **Orders** | `GET /api/v1/orders`, `GET /api/v1/orders/{orderId}` (ADR-0102) |

## Excluded from `order.yaml`

| Area | Module |
| --- | --- |
| **Payment Intent** | **`payment.yaml` only** — `POST /api/v1/orders/{orderId}/payment-intents` (ADR-0109) |

## Rules

- Organize by **bounded-context ownership**, not URL prefix aesthetics.
- **Do not** split Cart or Checkout into separate OpenAPI files in MVP.
- **Preserve** approved routes and authorization rules.
- **`operationId`** naming (including checkout compound resources) — **OPEN** (ADR-0088, ADR-0092).

**Pass 3 contract:** [ADR-0194](./0194-openapi-pass3-order-authoring.md).

**Related:** [ADR-0083](./0083-modular-openapi-contract-first.md).