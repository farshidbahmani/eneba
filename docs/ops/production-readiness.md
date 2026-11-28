# Production readiness matrix

**Last verified:** 2026-11-28 (PHPUnit + frontend build). This is **not** a production go-live sign-off until manual Stripe and hosting checks are done.

Legend:

- ✅ **Verified (automated)** — covered by CI/local PHPUnit or build.
- 🔑 **Manual / credentials** — you must run with real secrets or browser.
- ⚠️ **Incomplete** — gap or follow-up before production.

## 1. Stripe payments

| Item | Status | Evidence |
|------|--------|----------|
| Checkout Session API | ✅ | `CheckoutSessionService`, `CheckoutTest`, OpenAPI `payment.yaml` |
| Webhook signature verification | ✅ | `StripeWebhookController`, `StripeWebhookTest` |
| Webhook idempotency | ✅ | `stripe_webhook_event` table + `StripeWebhookProcessor` |
| Hosted Checkout redirect UI | ✅ | `CheckoutPage` + success/cancel pages (no Stripe.js) |
| Real Test Mode card + CLI forward | 🔑 | `docs/ops/stripe-test-payments.md` |
| Production live keys | 🔑 | Set `sk_live_` and live webhook endpoint in Stripe Dashboard |

## 2. Buyer journey

| Step | Status | Evidence |
|------|--------|----------|
| Registration / session | ✅ | Identity tests, CSRF on mutating routes |
| Browse / search / PDP | ✅ | Storefront discovery tests (38 backend) |
| Cart / merge | ✅ | `CartTest` |
| Checkout review + commit | ✅ | `CheckoutTest` |
| Payment + fulfillment + keys | ✅ | `CheckoutTest` (webhook); 🔑 full path with Stripe Hosted Checkout |
| Order history / key reveal | ✅ | Orders API + frontend pages |

## 3. Security

| Control | Status | Notes |
|---------|--------|-------|
| Buyer auth (session) | ✅ | `security.yaml` API firewall, `BuyerAuthenticator` |
| Admin RBAC | ✅ | Admin 27 PHPUnit, commerce 403 for content manager |
| CSRF on POST/PATCH/DELETE | ✅ | `CsrfGuard` on cart, checkout, checkout-sessions, auth |
| Stripe webhook no auth firewall | ✅ | `webhooks` firewall; signature or explicit unsigned flag |
| Digital key encryption at rest | ✅ | `DigitalKeyEncryption`, shared persistence package |
| Keys not in admin UI | ✅ | Import-only, stock counts |
| Guest checkout-session blocked | ✅ | `CheckoutSessionAuthTest` |
| Secret management | 🔑 | Document `.env.local`; use secret manager in prod |
| Rate limiting / WAF | ⚠️ | Not in app; rely on edge proxy in production |
| Buyer login throttling | ⚠️ | Admin has throttling; buyer API does not yet |

## 4. Database & cache

| Item | Status | Evidence |
|------|--------|----------|
| FKs + commerce indexes | ✅ | `Version20261128140000`, `Version20261128170000` (PI lookup) |
| Pessimistic lock on reserve | ✅ | `InventoryReservationService` |
| Transactions on order commit | ✅ | Order services (flush boundaries) |
| Redis shell cache | 🔑 | Set `REDIS_URL`; `config/packages/redis_cache.php` |
| Filesystem cache fallback | ✅ | Default `cache.app` without Redis |

## 5. UI / UX

| Item | Status | Notes |
|------|--------|-------|
| Commerce pages responsive | ✅ | `commerce.css` `@media (max-width: 640px)` |
| Checkout Stripe UI | ✅ | Payment Element |
| Admin login / CMS | 🔑 | Browser smoke with your admin user |
| Full responsive pass all pages | 🔑 | Manual viewport testing recommended |

## 6. Observability

| Item | Status | Notes |
|------|--------|-------|
| Commerce route logging | ✅ | `CommerceDiagnosticsSubscriber` (path/method/status) |
| Structured JSON logs | ⚠️ | Uses default Symfony logger; add Monolog JSON formatter in prod |
| Metrics / APM | ⚠️ | Not integrated |
| Health endpoint | ✅ | OpenAPI health module / discovery tests |

## 7. Deployment

| Item | Status | Notes |
|------|--------|-------|
| Docker Postgres + Redis | ✅ | `backend/compose.yaml` |
| App containers / K8s | ⚠️ | Run PHP + static frontend via your platform |
| Env documentation | ✅ | `backend/.env`, `admin/.env`, `frontend/.env.example` |
| Migrations from admin | ✅ | `admin/migrations` single DDL source |

## 8. Backup / recovery

| Item | Status | Notes |
|------|--------|-------|
| Runbook | ✅ | `docs/ops/backup-recovery.md` |
| Automated backups | 🔑 | Ops schedules `pg_dump` + R2 sync |

## Regression commands

```bash
cd admin && php bin/console doctrine:migrations:migrate -n
cd backend && php bin/phpunit
cd admin && php bin/phpunit
cd frontend && npm run build
```

Set `DATABASE_URL` and `KEY_ENCRYPTION_SECRET` consistently across apps.