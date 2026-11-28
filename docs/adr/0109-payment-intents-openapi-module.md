# PaymentIntent operation OpenAPI ownership

**Status:** accepted (2026-11-25)  
**Phase:** 6 Specifications

**Context:** PaymentIntent route ADR-0095; modular OpenAPI ADR-0083; order auth ADR-0044.

**Decision — pattern:** **P-Y**

---

## Rules

- Define **`POST /api/v1/orders/{orderId}/payment-intents`** **exclusively** in **`docs/api/v1/payment.yaml`**.
- **Payment** owns the operation (Stripe PI + integration — Payment bounded context).
- **HTTP path unchanged** — order-scoped; **do not** move to `/payment/...`.
- **No** duplicate definition in **`order.yaml`**.
- **No** second `$ref` definition elsewhere.
- Document in OpenAPI:
  - **`pending_payment`** only (ADR-0095)
  - **Order ownership** / buyer authorization (ADR-0044)
  - **Per-order Stripe idempotency** (ADR-0054, ADR-0095)

**`operationId`:** `payment_payment_intents_create` — [ADR-0120](./0120-payment-intent-operation-id.md); authored [ADR-0195](./0195-openapi-pass4-payment-authoring.md).

**Related:** [ADR-0095](./0095-payment-intent-create-endpoint.md), [ADR-0083](./0083-modular-openapi-contract-first.md).