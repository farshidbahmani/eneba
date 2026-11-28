# ADR-0204: Stripe Hosted Checkout (Checkout Sessions)

**Status:** Accepted (2026-11-28)  
**Context:** Prior MVP exposed PaymentIntents for Stripe.js Payment Element (ADR-0095). Buyer UX and PCI scope favor **Stripe Checkout** redirect.

## Decision

- **Create** Stripe **Checkout Sessions** (`mode: payment`) server-side after order commit.
- **Redirect** buyers to `checkoutUrl`; **never** confirm payment in the storefront.
- **Fulfill** on verified webhooks (`checkout.session.completed` with `payment_status: paid`) and on **`POST …/checkout-sessions/confirm`** (Stripe API session retrieve with `payment_status: paid` for the buyer’s order). Both paths share the same fulfillment handler and stay idempotent with webhooks.
- **Success/cancel** URLs on the SPA (`/checkout/success`, `/checkout/cancel`); success page calls **confirm** when `session_id` is present, then polls order API.

## API

- `POST /api/v1/orders/{orderId}/checkout-sessions` → `{ checkoutSessionId, checkoutUrl }`
- `POST /api/v1/orders/{orderId}/checkout-sessions/confirm` → `{ orderId, status, paymentStatus, fulfillmentStatus }` (Stripe-verified paid session)
- Replaces public `POST .../payment-intents` (removed).

## Related

- [ADR-0095](./0095-payment-intent-create-endpoint.md) (superseded for buyer UX)
- [ADR-0062](./0062-payment-success-fulfillment-orchestration.md)
- [ADR-0007](./0007-stripe-test-mode.md)