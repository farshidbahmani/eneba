# PaymentIntent creation endpoint

**Status:** accepted (2026-11-25)  
**Phase:** 6 Specifications

**Context:** Checkout commit ADR-0094; Stripe test mode ADR-0007; TX boundaries ADR-0054; order auth ADR-0044; single pending ADR-0034.

**Decision — pattern:** **P-A**

**Route:**

- **`POST /api/v1/orders/{orderId}/payment-intents`**

**Parameter:** `{orderId}` — **UUID** (ADR-0093).

---

## Behavior

- Operates only on an **existing** order in **`pending_payment`** status (ADR-0028).
- **Creates** a Stripe PaymentIntent if **none** exists for the order, or **returns** the **existing** PaymentIntent for that order.
- **Idempotent per order:** use stable Stripe **Idempotency-Key** derived from **order id** (ADR-0054).
- Repeated calls **MUST NOT** create duplicate PaymentIntents or duplicate charges.
- **MUST NOT:** create an order, mutate cart, reserve inventory, or start a second checkout (ADR-0094).

**Authorization:**

- Verify **order ownership** via authenticated **server-side session** and **buyer-scoped** rules (ADR-0044).

**Transaction / locking:**

- PaymentIntent creation and Stripe calls follow ADR-0054: **no Stripe call while inventory row locks are held**.

**Response:**

- Return **only** the minimum fields the frontend needs to complete Stripe payment.
- Exact field names (`clientSecret`, `paymentIntentId`, etc.) — **OPEN**.

**Forbidden:**

- **Do not** use **GET** for an operation that may **create** a PaymentIntent.

**OPEN:**

- HTTP status codes and Problem Details when order is **not** `pending_payment`
- **403** vs **404** for cross-owner (ADR-0044 pattern)
- Reconciliation of ADR-0054 **TX2** (persist PI reference) with this HTTP step
- **OpenAPI module:** `payment.yaml` only — [ADR-0109](./0109-payment-intents-openapi-module.md)
- **operationId:** [ADR-0120](./0120-payment-intent-operation-id.md)

**Related:** [ADR-0094](./0094-checkout-url-paths.md), [ADR-0054](./0054-order-create-stripe-transactions.md), [ADR-0061](./0061-stripe-webhook-route.md).