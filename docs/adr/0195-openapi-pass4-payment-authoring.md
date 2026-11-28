# OpenAPI pass 4 — Payment module

**Status:** accepted (2026-11-26)  
**Phase:** 6 Specifications

**Context:** Payment scope ADR-0112; PaymentIntent ADR-0095, ADR-0109; operationId ADR-0120 (**PI-1**); pass 3 ADR-0194.

**Decision — pattern:** **AE-6d** — author **`docs/api/v1/payment.yaml`** with the **sole** public Payment operation.

---

## Artifacts

| Path | Role |
| --- | --- |
| [`docs/api/v1/payment.yaml`](../api/v1/payment.yaml) | `payment_payment_intents_create` only |
| [`docs/api/v1/_components.yaml`](../api/v1/_components.yaml) | **`PaymentIntentCreateResponse`** |
| [`docs/api/openapi.root.yaml`](../api/openapi.root.yaml) | Composition **`$ref`** for payment-intents path |

## Contract

| Item | Rule |
| --- | --- |
| **HTTP** | `POST /api/v1/orders/{orderId}/payment-intents` |
| **operationId** | `payment_payment_intents_create` (ADR-0120) |
| **Success** | **200** + `{ paymentIntentId, clientSecret }` (closes ADR-0095 response field names for MVP contract) |
| **Auth** | Authenticated buyer; cross-owner → **404** (ADR-0044) |
| **CSRF** | Required on **POST** (ADR-0043) |
| **Order state** | **`pending_payment` only**; otherwise **409** Problem (`type` registry **OPEN** — ADR-0095) |

## Excluded (unchanged)

- No GET payment status polling (ADR-0112).
- No public refund API.
- Stripe webhook remains **`docs/api/webhooks/stripe.md`** (ADR-0108).

**Next pass:** **`meta.yaml`** health operations (ADR-0104, ADR-0121) or acceptance **AC-040+**.

**Related:** [ADR-0112](./0112-payment-openapi-module-scope.md), [ADR-0194](./0194-openapi-pass3-order-authoring.md), [ADR-0095](./0095-payment-intent-create-endpoint.md).