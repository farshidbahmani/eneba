# Payment OpenAPI module scope (MVP)

**Status:** accepted (2026-11-25)  
**Phase:** 6 Specifications

**Context:** PaymentIntent ADR-0095, ADR-0109; order detail ADR-0102; webhooks ADR-0108; refunds ADR-0021+.

**Decision — pattern:** **Pay-Y** — **`docs/api/v1/payment.yaml`** is **minimal** in MVP.

---

## Documented in `payment.yaml`

| Method | Path |
| --- | --- |
| **POST** | `/api/v1/orders/{orderId}/payment-intents` |

Plus module **description** only — no extra public ops.

**Behavior:** Create PI for authorized **`pending_payment`** order or return existing PI **idempotently** (ADR-0095, ADR-0054).

## Excluded from public API (MVP)

- **No** `GET .../payment` (or similar) **payment-status polling** endpoint.
- **No** public **refund** API — refunds **backend-controlled** per approved ADRs.
- **Stripe webhooks** — **`docs/api/webhooks/stripe.md`** only (ADR-0108); not in `payment.yaml` `paths`.

## Buyer-visible payment state

- **`GET /api/v1/orders/{orderId}`** — order/payment status for buyers (ADR-0102).
- **Webhooks** — authoritative **async** payment transitions (ADR-0007, ADR-0033).

**Pass 4 contract:** [ADR-0195](./0195-openapi-pass4-payment-authoring.md).

**Related:** [ADR-0109](./0109-payment-intents-openapi-module.md).