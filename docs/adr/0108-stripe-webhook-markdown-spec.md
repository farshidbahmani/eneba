# Stripe webhook specification artifact

**Status:** accepted (2026-11-25)  
**Phase:** 6 Specifications

**Context:** Webhook route ADR-0061; idempotency ADR-0046; CSRF ADR-0043; order mapping ADR-0033; v1 OpenAPI ADR-0083.

**Decision — pattern:** **W-A** — dedicated human-readable spec.

**Artifact:** **`docs/api/webhooks/stripe.md`**

---

## Requirements

- **`POST /api/webhooks/stripe`** remains **outside** the **`/api/v1`** OpenAPI bundle (ADR-0061).
- Document:
  - HTTP **method** and **route**
  - Required **`Stripe-Signature`** header
  - **Raw request body** requirement for signature verification
  - Verification using configured **`STRIPE_WEBHOOK_SECRET`**
  - **CSRF-exempt**; authentication **only** via Stripe signature (ADR-0043, ADR-0061)
  - Durable **event id** persistence, **unique constraint**, duplicate → **HTTP 200** without side effects (ADR-0046)
  - Relevant **event types** and behavior per Payment/Order ADRs (**detail OPEN** in markdown body)
  - **Retry** / failure expectations consistent with ADRs — **handler TX OPEN** (ADR-0046)
- **Do not** duplicate webhook as a buyer-facing operation in any **v1** bounded-context OpenAPI module.

**OPEN:**

- CI validation of this markdown spec
- Whether `payment.yaml` links to `stripe.md` as external doc only

**Related:** [ADR-0061](./0061-stripe-webhook-route.md), [ADR-0075](./0075-local-stripe-webhooks-stripe-cli.md).