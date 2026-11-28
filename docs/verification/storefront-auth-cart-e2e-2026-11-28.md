# Storefront auth & cart — verification (2026-11-28)

**Environment:** Vite `http://localhost:5174`, API proxy → `http://127.0.0.1:8000`. Browser automation used `localhost:5174`.

**Test buyer:** `e2e-browser-28nov@example.test` / `longpassword12`

## Code fixes (inventory & UX)

| Area | Change |
|------|--------|
| Authoritative stock | New `OfferEffectiveAvailability` reconciles storefront/cart availability with **available digital key count** (`DigitalKeyStockCounter`). Wired into PDP, listing cards, listing eligibility, `CartService`, `CartResponseFactory`, and checkout commit. |
| PDP / cards | Offers with 0 keys surface as `out_of_stock`; Add-to-cart disabled with “Out of stock”. Cards with `listingPriceCents === 0` show disabled quick-add. |
| Quick-add errors | `QuickAddToCart` uses `addLine` + `notifyCartMessage`; failures show **CartToast** (422 / no offers / network). |
| Listing (test DB) | `ProductListingTest` seeds keys for Nebula demo offer only in PHPUnit (not production data). |

## Automated test results (this run)

| Suite | Result |
|-------|--------|
| Backend PHPUnit | **48/48 pass**, 236 assertions (`php vendor/bin/phpunit`) |
| Frontend build | **Pass** (`npm run build` — `tsc -b && vite build`) |
| Frontend unit | **Pass** (`npm run test` — cart guards, `pollOrderFulfillment`) |
| New regression tests | `OfferEffectiveAvailabilityTest` (3), `CartTest::testRemoveLine`, `IdentityAuthTest::…`, `CheckoutTest` (hosted session + webhooks), `CheckoutSessionAuthTest` |

## Browser E2E scenario matrix (re-run 2026-11-28)

| # | Scenario | Desktop | Mobile (390×844) | Notes |
|---|----------|---------|------------------|-------|
| 1 | Registration / login (prior session) | **Pass** | **Pass** (register form at 390px: Create account, email, password, Sign in link) | Login form also renders at 390px (Welcome back, Sign in). |
| 2 | Wrong-password login | **Pass** | **Pass** | Submit shows “Please wait…” loading; user stays on `/login` (no redirect). API **401** covered by `IdentityAuthTest`. |
| 3 | Session / logout (prior session) | **Pass** | Not re-run | |
| 4 | Guest cart + merge (prior session) | **Pass** | Not re-run | |
| 5 | Cart line removal | **Pass** | Not re-run | Remove Nebula line → empty cart; header badge cleared (“Cart” without count). |
| 6 | Quantity &gt; available stock | **Pass** | Not re-run | Qty 5 with 1 key: cart shows “Only 1 in stock — total adjusted”; **Dismiss** on cart error banner (stock validation). |
| 7 | Inventory consistency (Arena Kings) | **Pass** | **Pass** (PDP at 390px) | API `availability: out_of_stock`; PDP “Out of stock” + disabled button (not “In stock”). |
| 8 | Listing quick-add / toasts | **Pass** (by design) | Not re-run | Catalog listing shows only purchasable SKUs (8 products with keys on this DB). OOS SKUs omitted from listing; cards use disabled quick-add when no purchasable price. |
| 9 | Forgot / reset password | **Partial** | Not re-run | **Reset confirm + login with new password** verified via PHPUnit + token fixture. Browser forgot/reset with Mailpit **not** run (no token captured from mail). |

## Data caveat (unchanged)

Use **Nebula Drift** or **Inventory Test Product** offers that have rows in `inventory_digital_key` with `state = available` for successful add-to-cart. Offers marked `in_stock` in the DB but with **zero** keys now correctly appear as **out of stock** everywhere.

## Prior UI fixes (still in place)

- Mobile store listing: `.store-filters { position: static }` below 900px.
- Header auth bootstrap: `…` while `auth.loading`.

## Stripe Hosted Checkout (2026-11-28)

| Step | Implementation |
|------|----------------|
| Cart → pay | `CartPage` uses `cartCanCheckout`; checkout disabled for empty/OOS lines |
| Session | `CheckoutPage` → review → commit → `POST /api/v1/orders/{id}/checkout-sessions` → `window.location` to `checkoutUrl` |
| Success | `/checkout/success?order_id=` polls `GET /api/v1/orders/{id}` until `fulfilled` (webhook-driven; redirect alone does not reveal keys) |
| Cancel | `/checkout/cancel` → return to cart |
| Backend | ADR [0204](../adr/0204-stripe-hosted-checkout.md); migration `Version20261128180000` |

Manual browser run through real Stripe Test Mode (card + `stripe listen`) is optional; PHPUnit covers fulfillment path with unsigned webhooks in test env.

## Connectivity

- Frontend and backend reachable on `localhost:5174` / proxied API.
- No additional Vite instance started.