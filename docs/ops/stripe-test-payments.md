# Stripe Test Mode — local payments

End-to-end fulfillment uses **Stripe Hosted Checkout**: the backend creates a **Checkout Session**, the buyer pays on Stripe’s page, and fulfillment runs only after a verified **`checkout.session.completed`** webhook (`payment_status: paid`).

## 1. Stripe Dashboard / CLI

1. Create or use a Stripe **Test Mode** account.
2. Install [Stripe CLI](https://stripe.com/docs/stripe-cli).
3. `stripe login`

## 2. Environment

**`backend/.env.local`**

```env
STRIPE_SECRET_KEY=sk_test_...
STRIPE_WEBHOOK_SECRET=whsec_...   # from `stripe listen` output
STRIPE_WEBHOOK_ALLOW_UNSIGNED=false
KEY_ENCRYPTION_SECRET=<same as admin>
FRONTEND_BASE_URL=http://localhost:5173   # or your Vite port — success/cancel URLs
```

**`frontend/.env.local`**

No Stripe publishable key is required for Hosted Checkout (buyer leaves the storefront).

Restart Vite after changing frontend env.

**`STRIPE_SECRET_KEY` is required** for manual Hosted Checkout in `dev`. Without it the API returns **503 Stripe not configured** (PHPUnit still uses `TestStripePaymentGateway` in the `test` kernel only).

## 3. Run stack

```bash
# Terminal A — Postgres/Redis (optional)
cd backend && docker compose up -d database redis

# Terminal B — API
cd backend && symfony server:start -d   # or php -S 127.0.0.1:8000 -t public

# Terminal C — Storefront
cd frontend && npm run dev

# Terminal D — Webhooks
.\scripts\stripe-webhook-forward.ps1
```

Copy the **`whsec_`** secret from the listen command into `STRIPE_WEBHOOK_SECRET`.

Run admin migration `Version20261128180000` (Stripe Checkout Session id on `commerce_order`) if not already applied.

## 4. Buyer flow (manual)

1. Register / sign in on the storefront.
2. Add a product with **imported keys** in admin (offer in stock).
3. Cart → **Proceed to checkout** → redirect to Stripe Hosted Checkout.
4. Enter `4242 4242 4242 4242`, any future expiry, any CVC → **Pay**.
5. Success URL loads `/checkout/success?orderId=…&session_id=…`; the storefront calls **`POST /checkout-sessions/confirm`** (Stripe API retrieve, `payment_status: paid`) and polls order status until fulfilled. Webhooks remain the primary path; confirm is the verified fallback when webhooks are delayed or missing.
6. Order detail shows **fulfilled** and key reveal (never trust the redirect alone).

**Cancel:** abandon Stripe Checkout → `/checkout/cancel` with a link back to the cart.

## 5. Automated evidence

PHPUnit (no real Stripe network):

- `backend/tests/Order/CheckoutTest.php` — review → commit → checkout session → `checkout.session.completed` → fulfilled + keys; duplicate webhook idempotent; `checkout.session.expired` releases reservation.
- `backend/tests/Payment/StripeWebhookTest.php` — rejects unsigned when secret configured.
- `backend/tests/Payment/CheckoutSessionAuthTest.php` — guest cannot create checkout session.

Frontend:

- `npm run test` — cart checkout guards + success-page polling helper.

Real card charges are **manual** with your test keys (section 4).