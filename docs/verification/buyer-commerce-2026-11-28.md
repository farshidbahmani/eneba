# Buyer commerce verification — 2026-11-28

## Automated checks

| Check | Command | Notes |
| --- | --- | --- |
| Backend tests | `cd backend && php vendor/bin/phpunit` | Identity, discovery, cart, **hosted checkout**, webhook security, CSRF |
| Frontend build | `cd frontend && npm run build` | TypeScript + Vite production bundle |
| Frontend unit | `cd frontend && npm run test` | Cart checkout guards, fulfillment polling helper |

## Verified flows (PHPUnit)

- CSRF on cart mutations (403 without token).
- Guest cart add/subtotal; stock validation; merge on register.
- Checkout review → commit → **`POST …/checkout-sessions`** → `checkout.session.completed` webhook → order detail keys.
- Duplicate `checkout.session.completed` webhook is idempotent.
- `checkout.session.expired` cancels order and releases reservation.
- Stripe webhook rejects missing signature when `STRIPE_WEBHOOK_SECRET` is set.
- Guests cannot create checkout sessions (`CheckoutSessionAuthTest`).
- Discovery listing invalid `genre` returns 422 problem `invalid-filter`.

## Hosted Checkout (frontend)

- Cart blocks checkout when empty, zero subtotal, or unavailable lines (`cartCanCheckout`).
- Checkout page: review → commit → create session → **redirect** to Stripe (`checkoutUrl`).
- `/checkout/success` polls backend order status until webhook fulfillment (or timeout).
- `/checkout/cancel` returns buyer to cart.
- Payment Element / `@stripe/*` packages removed from storefront.

## Fixes applied in this pass

- **Listing filters:** `ListingQueryParser` handles single-value facet query params (Symfony `InputBag::all($key)` compatibility).
- **Stripe webhook:** do not fall back to unsigned mode when webhook secret is configured.
- **Payments:** PaymentIntent + Stripe.js flow replaced by **Stripe Checkout Sessions** ([ADR-0204](../adr/0204-stripe-hosted-checkout.md)).
- **Tests:** stable auth emails, CMS meta assertions, cache-control, OpenAPI validator UUID + `assertGreaterThan`.

## Local configuration you must provide

- **`DATABASE_URL`** — same Postgres DB as `admin/`; migrations through `Version20261128180000` (checkout session column).
- **`KEY_ENCRYPTION_SECRET`** — required for key encryption and fulfillment reveal.
- **`STRIPE_SECRET_KEY`**, **`STRIPE_WEBHOOK_SECRET`** — Stripe Test Mode + CLI forward for manual E2E.
- **`FRONTEND_BASE_URL`** — must match Vite origin for Stripe success/cancel URLs.
- **`inventory_digital_key`** rows per offer (encrypted ciphertext); catalog offers alone do not create stock.
- **PostgreSQL port 5433** — optional `phpunit.postgresql.xml.dist` for isolated verification cluster.

## Known non-blockers

- OpenAPI documents `UuidV4`; seeded offers use UUID v5 — cart accepts any valid UUID.
- Webhook idempotency uses persisted event id + transaction; extremely concurrent duplicate deliveries are rare in MVP.
- Manual Stripe Hosted Checkout E2E requires `stripe listen` and stocked offers; not run in CI.

## Admin / storefront

Storefront shell, homepage, meta, products, and auth remain covered by discovery + identity tests. Admin panel is not exercised by backend PHPUnit; validate manually after CMS edits.