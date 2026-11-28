# PaymentIntent `operationId`

**Status:** accepted (2026-11-25)  
**Phase:** 6 Specifications

**Context:** PaymentIntent route ADR-0095; payment module ADR-0109, ADR-0112; operationId rules ADR-0088, ADR-0092.

**Decision — pattern:** **PI-1**

**operationId:** **`payment_payment_intents_create`**

**HTTP:** `POST /api/v1/orders/{orderId}/payment-intents` (unchanged — ADR-0095)

---

## Rules

- Context prefix **`payment_`**.
- Plural resource **`payment_intents`** (aligned with path segment **`payment-intents`**).
- Action **`create`**.
- **Do not** embed **`order`** in `operationId` — **`{orderId}`** path scopes the operation.
- **snake_case** throughout.
- Define **only** in **`payment.yaml`** (ADR-0109).

**Related:** [ADR-0095](./0095-payment-intent-create-endpoint.md).