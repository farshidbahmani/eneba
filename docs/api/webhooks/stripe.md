# Stripe webhook — `POST /api/webhooks/stripe`

**Status:** Phase 6 specification (discovery); event-level detail **OPEN** where ADRs defer.  
**Governance:** [ADR-0108](../../adr/0108-stripe-webhook-markdown-spec.md), [ADR-0061](../../adr/0061-stripe-webhook-route.md).

This route is **not** part of the `/api/v1` OpenAPI modules. It is **server-to-server** only.

## HTTP

| | |
| --- | --- |
| **Method** | `POST` |
| **Path** | `/api/webhooks/stripe` |
| **Authentication** | Stripe **`Stripe-Signature`** header (mandatory) |
| **CSRF** | **Exempt** — signature verification is the auth mechanism ([ADR-0043](../../adr/0043-csrf-for-spa.md)) |
| **Session / JWT** | **Not used** |

## Request

- Body: **raw** Stripe event JSON (must not be pre-parsed/re-encoded before verification).
- Header: **`Stripe-Signature`** — verify using **`STRIPE_WEBHOOK_SECRET`** ([ADR-0047](../../adr/0047-secrets-management.md)).
- Invalid or missing signature → **400** ([ADR-0061](../../adr/0061-stripe-webhook-route.md)).

## Idempotency and durability

Per [ADR-0046](../../adr/0046-stripe-webhook-idempotency-store.md):

- Verify signature **before** persist or process.
- Persist Stripe **event id** (`evt_…`) with **unique constraint**.
- **Duplicate** event id → **HTTP 200**, **no** side effects.
- Do not mark processed until required **business effects** complete.
- Business-level idempotency for allocation, release, refund remains independent.

## Business handling

Order/payment transitions: [ADR-0033](../../adr/0033-stripe-webhook-order-transitions.md).  
Handler transaction boundaries, retry policy, and processing status enum — **OPEN**.

## Local development

Stripe CLI forwarding: [ADR-0075](../../adr/0075-local-stripe-webhooks-stripe-cli.md) → `http://localhost/api/webhooks/stripe` via Nginx.