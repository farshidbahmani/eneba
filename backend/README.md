# Backend (Symfony)

Discovery storefront APIs for **ADR-0200** (`GET /api/v1/storefront/shell`, `GET /api/v1/homepage`, `GET /api/v1/storefront/meta`).

Catalog and Storefront Doctrine entities live in the shared package `packages/persistence/` (`marketplace/persistence`). **All DDL migrations run from `admin/`** (see ADR-0203).

## Setup

```bash
cd backend
composer install
cp .env .env.local   # optional: APP_SECRET, DATABASE_URL override
```

**PostgreSQL only.** Default `DATABASE_URL` uses your local PostgreSQL 18 / pgAdmin server (`127.0.0.1:5432`, database `eneba_marketplace`). Put the real `postgres` password in `backend/.env.local` and `admin/.env.local` (same URL in both apps).

First-time database setup (PowerShell, uses `PGPASSWORD`):

```powershell
$env:PGPASSWORD = 'your-pgAdmin-password'
.\scripts\setup-dev-database.ps1
```

## Database

Apply schema (admin only, shared database):

```bash
cd ../admin
php bin/console doctrine:migrations:migrate --no-interaction
```

Catalog products, offers, inventory keys, and storefront layout (navigation, homepage, footer) are created through the **admin panel** on the shared database. There is no demo-data console command in `backend/`.

## Tests

Requires PostgreSQL (same URL as `.env.test`):

```bash
php bin/phpunit
```

Optional isolated PG verification cluster on port **5433** (trust auth, no pgAdmin password):

```powershell
.\scripts\verify-postgresql.ps1
php bin/phpunit -c phpunit.postgresql.xml.dist
```

Optional platform check: `php scripts/compare-platform-payloads.php`.

## Media / CDN

When **Cloudflare R2** is configured in the admin panel (`setting.cloudflare_r2.public_url`), Discovery APIs build public image URLs against that CDN (same as the admin media library). Uploaded CMS assets use the object storage key path; legacy seed URLs (`media.example.test`) and old `http://127.0.0.1:8000/media/…` links are rewritten to the CDN when possible.

If R2 is not configured, URLs fall back to `MEDIA_PUBLIC_BASE_URL` + `/media/{storageKey}` served by `MediaDeliveryController` from `var/media/`.

### Shell cache (navigation / footer)

`GET /api/v1/storefront/shell` is cached server-side (`cache.storefront_shell`), keyed by `storefront_shell_cache.revision` (bumped from admin on nav/footer saves). Set optional `REDIS_URL` in `.env.local` to use Redis for that pool (`config/packages/redis_cache.php`); otherwise the filesystem adapter is used. The JSON includes `revision`; the storefront polls `GET /api/v1/storefront/shell/revision` so menu changes appear without a hard refresh.

## Buyer commerce (cart → checkout → Stripe → orders)

OpenAPI: [`docs/api/v1/order.yaml`](../docs/api/v1/order.yaml), [`payment.yaml`](../docs/api/v1/payment.yaml), webhook [`docs/api/webhooks/stripe.md`](../docs/api/webhooks/stripe.md).

Run migrations through `admin/migrations/Version20261128180000.php` before using cart/checkout (checkout session column).

**Inventory:** stock per offer = count of `inventory_digital_key` rows in state `available`. Inserts must use `DigitalKeyEncryption` (env `KEY_ENCRYPTION_SECRET`); plaintext keys are never stored.

**Env (production):** `KEY_ENCRYPTION_SECRET`, `STRIPE_SECRET_KEY`, `STRIPE_WEBHOOK_SECRET` (set `STRIPE_WEBHOOK_ALLOW_UNSIGNED=true` only for local unsigned test webhooks).

**Stripe Test Mode (local):** Set `STRIPE_SECRET_KEY` and `FRONTEND_BASE_URL` in `.env.local` for Hosted Checkout Sessions. Forward webhooks with `scripts/stripe-webhook-forward.ps1`. See [`docs/ops/stripe-test-payments.md`](../docs/ops/stripe-test-payments.md).

**Production readiness checklist:** [`docs/ops/production-readiness.md`](../docs/ops/production-readiness.md).

**Flow:** session cart → `POST /api/v1/checkout/reviews` (buyer) → `…/commit` reserves keys for 20m → `POST /api/v1/orders/{id}/checkout-sessions` → redirect to Stripe Hosted Checkout → `POST /api/webhooks/stripe` (`checkout.session.completed`) allocates keys and fulfills order.

PHPUnit: `tests/Order/CartTest.php`, `tests/Order/CheckoutTest.php` (tests use `CommerceTestInventory` and `StorefrontTestFixtures` in isolation; production DB is untouched).

End-to-end verification notes: [`docs/verification/buyer-commerce-2026-11-28.md`](../docs/verification/buyer-commerce-2026-11-28.md).

## Docs

- JSON examples: [`../docs/api/examples/homepage-section-content.json`](../docs/api/examples/homepage-section-content.json)
- Collection slugs: [`../docs/requirements/storefront-collection-slugs.md`](../docs/requirements/storefront-collection-slugs.md)