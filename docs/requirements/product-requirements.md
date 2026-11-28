# Product requirements (discovery)

**Status:** Phase 1–5 **approved**; Phase 6 specifications / API contracts **approved** (2026-11-26, **AE-9** — [ADR-0199](../adr/0199-phase-6-spec-discovery-complete.md)).  
**Tracked OPEN:** guest cart cleanup schedule, reservation expiry job, rate limit **numbers**, CSP (incl. R2 media origins), webhook TX boundaries, review/cart JSON schemas, Deptrac, audit severities, Trivy, Compose ports/images, Vite proxy details, Messenger async message list, **backup retention/encryption/restore/RTO**, **email provider/templates/async reset**, worker supervision/Cloudflare edge, R2 bucket/domain/URL conventions, zero-downtime/staging approvals, and other items explicitly deferred in ADRs — not assumed until decided.
**Deferred:** All explicitly OPEN items remain OPEN until a dedicated decision requires them.
**Governance:** Confirmed decisions in PR-001–050, AR-001–016, IR-001–036, SC-001–124, and ADRs 0001–0202 are frozen unless you explicitly reopen them. Storefront layout **SF-1** — [ADR-0200](../adr/0200-storefront-content-database-driven.md) (2026-11-26).
**Baseline:** [`official-assignment-summary.md`](official-assignment-summary.md)

---

## Confirmed scope decisions

| ID | Decision | Date | ADR |
| --- | --- | --- | --- |
| PR-001 | Seed-only catalog: fixtures + optional scripts; no seller/admin UI | 2026-11-25 | [ADR-0002](../adr/0002-catalog-via-seed-data.md) |
| PR-002 | Engineering focus: checkout, inventory allocation, transactional consistency, concurrency, secure key delivery | 2026-11-25 | (rationale in ADR-0002) |
| PR-003 | Data loading separated from core domain (future admin/seller UI possible) | 2026-11-25 | ADR-0002 |
| PR-004 | Platform & Region on Product only; Offers = Seller + Price + stock per Product | 2026-11-25 | [ADR-0003](../adr/0003-product-offer-attribute-model.md) |
| PR-005 | Cart line: qty 1–5 per Offer, stock-capped; one unique key per unit; no double allocation | 2026-11-25 | [ADR-0004](../adr/0004-cart-line-quantity.md) |
| PR-006 | Guest cart (session/browser); auth required for checkout/history; merge on login/register | 2026-11-25 | [ADR-0005](../adr/0005-guest-cart.md) |
| PR-007 | Order list summary; keys only on order detail; list API never exposes keys | 2026-11-25 | [ADR-0006](../adr/0006-order-history-and-key-access.md) |
| PR-008 | Stripe Test Mode: Payment Intents, webhooks, idempotency, server-side fulfillment gate | 2026-11-25 | [ADR-0007](../adr/0007-stripe-test-mode-payments.md) |
| PR-009 | MVP catalog: game keys only (PC/console); genre categories; other digital types out of scope | 2026-11-25 | [ADR-0008](../adr/0008-catalog-product-types.md) |
| PR-010 | Single currency EUR; money as integer minor units (cents); no float money math | 2026-11-25 | [ADR-0009](../adr/0009-single-currency-eur.md) |
| PR-011 | Homepage blocks: banner, best sellers, deals, category shortcuts; per-block API | 2026-11-25 | [ADR-0010](../adr/0010-homepage-blocks.md) |
| PR-012 | Store: F1–F4, S1–S2; catalog price = min eligible offer; no S3 on store | 2026-11-25 | [ADR-0011](../adr/0011-store-filters-and-sorting.md) |
| PR-013 | Search: pg_trgm, ranked, threshold; same product-card + listingPriceCents | 2026-11-25 | [ADR-0012](../adr/0012-product-search-pg-trgm.md) |
| PR-014 | Auth: register/login/logout + password reset; no email verify/social/MFA | 2026-11-25 | [ADR-0013](../adr/0013-buyer-authentication-mvp.md) |
| PR-015 | Deals: `isDeal` curation; optional `referencePriceCents`; no promo engine | 2026-11-25 | [ADR-0014](../adr/0014-deals-and-reference-pricing.md) |
| PR-016 | One cover per product; thumbnail + full PDP variant; no gallery | 2026-11-25 | [ADR-0015](../adr/0015-product-cover-images.md) |
| PR-017 | Seed targets: 30 products, offer/key counts, race-test concurrency scenario | 2026-11-25 | [ADR-0016](../adr/0016-seed-volume-and-demo-fixtures.md) |
| PR-018 | Best sellers: top 8 by seeded `salesCount`; tie-break product ID | 2026-11-25 | [ADR-0017](../adr/0017-best-sellers-homepage-block.md) |
| PR-019 | PDP metadata fields; offers sorted by price asc; unavailable not purchasable | 2026-11-25 | [ADR-0018](../adr/0018-product-detail-page.md) |
| PR-020 | Reserve on order create (20 min TTL); allocate on payment success; conflict if late pay | 2026-11-25 | [ADR-0019](../adr/0019-key-reservation-and-allocation.md) |
| PR-021 | Reserve binds specific key rows: available → reserved → allocated | 2026-11-25 | [ADR-0020](../adr/0020-reserve-specific-key-rows.md) |
| PR-022 | Late pay + no keys → `inventory_conflict`; auto full Stripe refund; no delivery | 2026-11-25 | [ADR-0021](../adr/0021-inventory-conflict-and-refund.md) |
| PR-023 | Order create: all-or-nothing reserve; no partial orders in MVP | 2026-11-25 | [ADR-0022](../adr/0022-atomic-order-and-reservation.md) |
| PR-024 | Snapshot offer prices at order create; PI amount = order total | 2026-11-25 | [ADR-0023](../adr/0023-order-price-snapshot.md) |
| PR-025 | Checkout: review → confirm → POST /orders → pay; no drift proceed | 2026-11-25 | [ADR-0024](../adr/0024-checkout-review-commit-pay.md) |
| PR-026 | `reviewId` + snapshot; 15m TTL; 409 on drift vs stored review | 2026-11-25 | [ADR-0025](../adr/0025-checkout-review-id-and-drift.md) |
| PR-027 | `payment_failed` vs `cancelled`; immediate key release; no refund if uncaptured | 2026-11-25 | [ADR-0026](../adr/0026-payment-failed-and-cancelled.md) |
| PR-028 | Success `fulfilled`; keys on detail; `fulfillment_failed` + refund if allocate fails | 2026-11-25 | [ADR-0027](../adr/0027-fulfilled-and-fulfillment-failed.md) |
| PR-029 | Orders start `pending_payment`; terminal states per ADRs; idempotent webhooks | 2026-11-25 | [ADR-0028](../adr/0028-pending-payment-status.md) |
| PR-030 | Reservation TTL → `expired`; release keys; cancel PI; late pay → inventory_conflict | 2026-11-25 | [ADR-0029](../adr/0029-reservation-expired-order.md) |
| PR-031 | Cart merge: sum same offer, clamp min(5, stock); qty 0 retained; notify clamp | 2026-11-25 | [ADR-0030](../adr/0030-guest-cart-merge-rules.md) |
| PR-032 | On `fulfilled`, server subtracts purchased qty from cart by offer id | 2026-11-25 | [ADR-0031](../adr/0031-cart-cleanup-on-fulfilled.md) |
| PR-033 | Order lines snapshot title, platform, region, genre, seller, offer id, thumb | 2026-11-25 | [ADR-0032](../adr/0032-order-line-snapshots.md) |
| PR-034 | Stripe PI/refund webhooks → order transitions per ADR-0033 | 2026-11-25 | [ADR-0033](../adr/0033-stripe-webhook-order-transitions.md) |
| PR-035 | One `pending_payment` order per buyer; reject second POST /orders | 2026-11-25 | [ADR-0034](../adr/0034-single-pending-checkout.md) |
| PR-036 | Cart add/update reject > min(5, stock); stale lines flagged not clamped | 2026-11-25 | [ADR-0035](../adr/0035-cart-quantity-validation.md) |

### Catalog model (summary)

- **Product** = one edition/variant (platform + region + descriptive attributes).
- **Offer** = seller’s price + stock (digital keys) for that product.
- Filters: product facets on products; **price** uses offer data.
- Different platform/region ⇒ **different Product**.
- **MVP types:** game keys only; genres as categories. ADR-0008.

Detail and trade-offs: ADR-0003, ADR-0008.

---

## Explicitly out of scope (assignment)

- Seller portal
- Admin UI for catalog or keys
- Gift cards, DLC, subscriptions, software keys (MVP)
- Email verification, social login, MFA (MVP auth)
- Any feature not in the official PDF unless deliberately added and justified

---

## User roles (confirmed so far)

| Role | In scope | Notes |
| --- | --- | --- |
| Guest | **CONFIRMED** (partial) | Browse per PDF; checkout/history require sign-in |
| Registered buyer | **CONFIRMED** | Register, login, logout, password reset, checkout, order history (ADR-0013) |
| Seller (as login) | **OUT** | Sellers exist only as **seeded entities**, not user accounts |
| Administrator | **OUT** | No admin UI; operations via seeds/scripts |

---

## Shopping (confirmed policy, lifecycle OPEN)

- Lines reference an **Offer** + quantity (1–5, ≤ stock). See ADR-0004.
- Guest cart + post-login merge. See ADR-0005.
- Edge cases (stock drift, concurrency, partial failure, cart merge): **required** to design for; exact rules **OPEN**.

## Orders & history (confirmed)

- List: date, status, total, item count (no keys). Detail: lines + keys + payment/fulfillment status. ADR-0006.

## Homepage & discovery (partial)

- Four blocks with separate backend sources; no frontend hardcoding. ADR-0010.
- Store filters & sort: F1–F4, S1–S2; `listingPriceCents` = min eligible offer. ADR-0011.
- Global search: pg_trgm; acceptance queries in ADR-0012.

## Payment (confirmed boundary)

- Stripe Test Mode; intents + webhooks; CI must not require live Stripe. ADR-0007. State machine & fulfillment timing **OPEN** (Phase 2).

## Seed data (confirmed targets)

30 products, offer/key volumes, race-test scenario. ADR-0016. Not final inventory schema.

## Infrastructure (Phase 5 — approved)

| ID | Decision | Date | ADR |
| --- | --- | --- | --- |
| IR-001 | Local Compose: Postgres, PHP-FPM, Nginx, Mailpit, Redis, RabbitMQ; Vite on host (no Node service) | 2026-11-25 | [ADR-0066](../adr/0066-local-docker-compose-topology.md) |
| IR-002 | Dev URL `http://localhost` only; dev TLS OUT | 2026-11-25 | ADR-0066 |
| IR-003 | Same-origin dev via Vite proxy → Nginx; sync CQRS default; RabbitMQ for approved async only | 2026-11-25 | ADR-0066, ADR-0052 |
| IR-004 | Redis/RabbitMQ creds via env; health checks + persistent volumes for stateful services | 2026-11-25 | ADR-0066, ADR-0047 |
| IR-005 | PR CI: full Compose (6 services), health wait, migrate, PHPUnit (S4); real PG/Redis/Rabbit/Mailpit in integration tests | 2026-11-25 | [ADR-0067](../adr/0067-ci-github-actions-compose.md) |
| IR-006 | Unit tests fast/isolated; Messenger transport tests use real RabbitMQ when applicable | 2026-11-25 | ADR-0067, ADR-0052 |
| IR-007 | Parallel blocking: S1–S4 unchanged; frontend `npm ci` + lint + typecheck + build on every PR | 2026-11-25 | ADR-0067, ADR-0048 |
| IR-008 | Production: single VPS Docker Compose; Nginx HTTPS + static `dist/` + `/api` → PHP-FPM | 2026-11-25 | [ADR-0068](../adr/0068-production-vps-compose-deployment.md) |
| IR-009 | Prod DB/Redis/Rabbit containerized; Messenger workers separate containers; PG container OK for MVP | 2026-11-25 | ADR-0068 |
| IR-010 | Internal services not public; prod secrets via deploy env; Vite build-only; prod SMTP (provider OPEN) | 2026-11-25 | ADR-0068, ADR-0047 |
| IR-011 | Compose: `docker-compose.yml` (dev + `workers` profile) + `docker-compose.prod.yml` (no Mailpit, HTTPS, workers) | 2026-11-25 | [ADR-0069](../adr/0069-docker-images-ghcr-compose-layout.md) |
| IR-012 | Images: multi-stage PHP-FPM + Nginx with embedded `dist/`; minimal runtime | 2026-11-25 | ADR-0069 |
| IR-013 | CI builds/pushes GHCR; SHA tags; VPS pull-only deploy; CI tests deployment artifacts | 2026-11-25 | ADR-0069, ADR-0067 |
| IR-014 | Prod deploy: pull → verify DB/migrations → one-off `migrate` (new PHP image) → roll app/nginx/workers → health check | 2026-11-25 | [ADR-0070](../adr/0070-production-migrations-and-deploy-order.md) |
| IR-015 | No migrations in FPM/worker entrypoint; no CI→prod DB; serialized migrations; expand/contract where needed | 2026-11-25 | ADR-0070 |
| IR-016 | Prod catalog seed NEVER automatic; manual one-off only (not in deploy pipeline) | 2026-11-25 | ADR-0070, ADR-0002 |
| IR-017 | Sessions + framework app cache on Redis; one DSN OK; prefixes for sessions/cache/rate limits | 2026-11-25 | [ADR-0071](../adr/0071-redis-sessions-and-app-cache.md) |
| IR-018 | No session/app cache on PHP container FS; Redis survives FPM lifecycle | 2026-11-25 | ADR-0071 |
| IR-019 | Prod TLS: host Certbot, LE HTTP-01, RO cert mounts into Nginx, systemd renew + nginx reload | 2026-11-25 | [ADR-0072](../adr/0072-production-tls-certbot-host.md) |
| IR-020 | HTTP for ACME; redirect app HTTP→HTTPS; HSTS prod-only (ADR-0045) | 2026-11-25 | ADR-0072, ADR-0045 |
| IR-021 | Health: `GET /api/v1/health/live` (process only) and `.../ready` (PG + Redis + RabbitMQ) | 2026-11-25 | [ADR-0073](../adr/0073-health-endpoints-live-ready.md) |
| IR-022 | Probes unauthenticated, minimal JSON; ready for post-deploy; live for liveness; no Stripe/Mailpit | 2026-11-25 | ADR-0073, ADR-0070 |
| IR-023 | Product covers: Cloudflare R2; absolute URLs in PG; browser loads media domain; Nginx does not serve covers | 2026-11-25 | [ADR-0074](../adr/0074-product-cover-images-r2.md) |
| IR-024 | R2 creds outside Git/images; seed/import only; no upload UI or image-processing service in MVP | 2026-11-25 | ADR-0074, ADR-0015 |
| IR-025 | Local Stripe webhooks: host Stripe CLI → `http://localhost/api/webhooks/stripe` via Nginx | 2026-11-25 | [ADR-0075](../adr/0075-local-stripe-webhooks-stripe-cli.md) |
| IR-026 | CLI signing secret in local `.env` only; raw-body verify same as prod; optional for dev, not required in CI | 2026-11-25 | ADR-0075, ADR-0046 |
| IR-027 | Logging L3: dev text stderr; prod+CI JSON stderr; shared Monolog, env formatters only | 2026-11-25 | [ADR-0076](../adr/0076-application-logging-monolog.md) |
| IR-028 | No secrets/keys/PII in logs; docker compose logs; correlation ID middleware OPEN | 2026-11-25 | ADR-0076 |
| IR-029 | Repo layout: `backend/`, `frontend/`, `infra/` (Compose + Dockerfiles), `.github/workflows/` at root | 2026-11-25 | [ADR-0077](../adr/0077-repository-layout-infra-backend-frontend.md) |
| IR-030 | UTC everywhere: TZ in containers, PG/PHP/Symfony; API ISO-8601 `Z`; logs UTC where configurable | 2026-11-25 | [ADR-0078](../adr/0078-utc-timezone.md) |
| IR-031 | No reliance on VPS host TZ; localized storefront time display OPEN / OUT for MVP | 2026-11-25 | ADR-0078 |
| IR-032 | Prod email: Symfony Mailer + `MAILER_DSN` (operator); Mailpit dev/CI; no VPS Postfix | 2026-11-25 | [ADR-0079](../adr/0079-production-mailer-dsn.md) |
| IR-033 | Env layout V3: `infra/.env`, Symfony `.env` + `.env.local`, separate Vite; no root `.env` | 2026-11-25 | [ADR-0080](../adr/0080-environment-files-layout.md) |
| IR-034 | Prod: daily automated `pg_dump` on VPS host; backups outside PG container; no creds in Git/scripts | 2026-11-25 | [ADR-0081](../adr/0081-production-postgres-backups.md) |
| IR-035 | Deploy D3: auto GHCR publish on `main` after blocking CI; manual VPS deploy by SHA; rollback via preserved tags | 2026-11-25 | [ADR-0082](../adr/0082-deploy-trigger-hybrid-ghcr.md) |
| IR-036 | Health exposure H-C: public minimal `live`; `ready` internal-only on prod; VPS `curl` for deploy verify | 2026-11-25 | [ADR-0073](../adr/0073-health-endpoints-live-ready.md) |

## Specifications (Phase 6 — approved)

| ID | Decision | Date | ADR |
| --- | --- | --- | --- |
| SC-001 | Contract-first modular OpenAPI 3.1 under `docs/api/v1/*.yaml` per bounded context + root index | 2026-11-25 | [ADR-0083](../adr/0083-modular-openapi-contract-first.md) |
| SC-002 | Spec is source of truth; contract before implement; PR updates owning module; no invented public Inventory HTTP unless decided | 2026-11-25 | ADR-0083, ADR-0050 |
| SC-003 | Central `docs/requirements/acceptance-criteria.md`; stable `AC-###` IDs; links to PR/AR/ADR/`operationId` | 2026-11-25 | [ADR-0084](../adr/0084-acceptance-criteria-document.md) |
| SC-004 | AC format F3: MUST for API/invariants; Gherkin for E2E journeys; one behavior per AC | 2026-11-25 | [ADR-0085](../adr/0085-acceptance-criterion-format.md) |
| SC-005 | Problem `type`: relative `/problems/...` in OpenAPI/AC; absolute HTTPS at runtime via canonical origin | 2026-11-25 | [ADR-0086](../adr/0086-problem-details-type-uris.md) |
| SC-006 | Shared OpenAPI `docs/api/v1/_components.yaml`; relative `$ref`; EUR cents; review shared schema changes | 2026-11-25 | [ADR-0087](../adr/0087-openapi-shared-components.md) |
| SC-007 | `operationId`: `{context}_{resource}_{action}` snake_case; globally unique; no HTTP/path in id | 2026-11-25 | [ADR-0088](../adr/0088-openapi-operation-id-naming.md) |
| SC-008 | API index `docs/api/README.md` (I1); links modules + `_components.yaml`; not an operation catalog | 2026-11-25 | [ADR-0089](../adr/0089-api-contract-readme-index.md) |
| SC-009 | Spec order W3: `_components.yaml` → `discovery.yaml` → Identity → Order/Payment; inventory stub only | 2026-11-25 | [ADR-0090](../adr/0090-openapi-authoring-order.md) |
| SC-010 | Action verbs V1: get/list/create/update/delete + domain verbs; no HTTP names as actions | 2026-11-25 | [ADR-0091](../adr/0091-openapi-operation-action-verbs.md) |
| SC-011 | Resource nouns R1: plural collections, singular get/singleton; not derived from URL paths | 2026-11-25 | [ADR-0092](../adr/0092-openapi-operation-resource-nouns.md) |
| SC-012 | URL paths U1: `/api/v1`, plural kebab-case, UUID `{productId}`, no context prefix, no trailing slash | 2026-11-25 | [ADR-0093](../adr/0093-rest-url-path-conventions.md) |
| SC-013 | Checkout C1: `POST /checkout/reviews` + `.../{reviewId}/commit`; order create HTTP on commit only; no pay on commit | 2026-11-25 | [ADR-0094](../adr/0094-checkout-url-paths.md) |
| SC-014 | `POST /orders/{orderId}/payment-intents`; pending_payment only; idempotent PI per ADR-0054; no GET side-effect | 2026-11-25 | [ADR-0095](../adr/0095-payment-intent-create-endpoint.md) |
| SC-015 | `ProductCard` PC2: required id/title/thumb/listingPrice/platform/region/isDeal; optional referencePrice only if real | 2026-11-25 | [ADR-0096](../adr/0096-product-card-schema.md) |
| SC-016 | Pagination G1: `limit`/`offset`; body items+total+limit+offset; DB paging; defaults 24/20 per ADR-0056 | 2026-11-25 | [ADR-0097](../adr/0097-pagination-envelope.md) |
| SC-017 | Store listing S-A: `GET /products` + `GET /products/{productId}`; no store/catalog prefix | 2026-11-25 | [ADR-0098](../adr/0098-store-products-list-route.md) |
| SC-018 | Search Q-A: `GET /search/products?q=`; ProductCard + pagination; separate from store list | 2026-11-25 | [ADR-0099](../adr/0099-global-search-route.md) |
| SC-019 | Homepage H-B: `GET /homepage` aggregate keys; per-block Discovery queries; no per-block public routes | 2026-11-25 | [ADR-0100](../adr/0100-homepage-aggregate-endpoint.md) |
| SC-020 | Cart K1: `GET /cart`, line CRUD under `/cart/lines`; same paths guest/buyer; no cart PUT; no reserve on cart | 2026-11-25 | [ADR-0101](../adr/0101-cart-http-routes.md) |
| SC-021 | Orders O-A: `GET /orders` + `GET /orders/{orderId}`; keys on detail only; 404 cross-owner; no /keys or current-pending | 2026-11-25 | [ADR-0102](../adr/0102-orders-list-and-detail-routes.md) |
| SC-022 | Identity I-A: `/auth/*` POST routes + `GET /csrf-token`; session auth; no JWT; no `/identity` prefix | 2026-11-25 | [ADR-0103](../adr/0103-identity-auth-routes.md) |
| SC-023 | Health OpenAPI in `meta.yaml`; `GET /health/live` + `/health/ready`; not in commerce modules | 2026-11-25 | [ADR-0104](../adr/0104-health-openapi-meta-module.md) |
| SC-024 | Catalog stub C-A: no public HTTP in MVP; reads via Discovery only; no seed/reload in OpenAPI | 2026-11-25 | [ADR-0105](../adr/0105-catalog-openapi-stub.md) |
| SC-025 | Cart lines L-B: `{offerId}` UUID v4 in paths; one line per offer; authz not from UUID secrecy | 2026-11-25 | [ADR-0106](../adr/0106-cart-line-offer-id-uuid.md) |
| SC-026 | Public ids U-1: UUID v4 for product/offer/order/review+; `UuidV4` in components; boundary validation | 2026-11-25 | [ADR-0107](../adr/0107-public-api-uuid-v4-ids.md) |
| SC-027 | Stripe webhook W-A: `docs/api/webhooks/stripe.md`; outside v1 bundle; sig + idempotency per ADR-0046 | 2026-11-25 | [ADR-0108](../adr/0108-stripe-webhook-markdown-spec.md) |
| SC-028 | PaymentIntent op P-Y: defined only in `payment.yaml`; order-scoped path; no duplicate in `order.yaml` | 2026-11-25 | [ADR-0109](../adr/0109-payment-intents-openapi-module.md) |
| SC-029 | Order module O-Y: `order.yaml` owns cart, checkout, orders; not payment-intents | 2026-11-25 | [ADR-0110](../adr/0110-order-openapi-module-scope.md) |
| SC-030 | Discovery D-Y: `discovery.yaml` sole module for products, search, homepage reads | 2026-11-25 | [ADR-0111](../adr/0111-discovery-openapi-module-scope.md) |
| SC-031 | Payment Pay-Y: `payment.yaml` only `POST .../payment-intents`; no poll/refund public API | 2026-11-25 | [ADR-0112](../adr/0112-payment-openapi-module-scope.md) |
| SC-032 | Identity Id-Y: `identity.yaml` owns all six auth+csrf ops; no `auth/me` until approved | 2026-11-25 | [ADR-0113](../adr/0113-identity-openapi-module-scope.md) |
| SC-033 | Money €1: omit `currency`; integer `*Cents` EUR only; document in `_components.yaml` | 2026-11-25 | [ADR-0114](../adr/0114-money-eur-cents-without-currency-field.md) |
| SC-034 | MoneyCents M-1: shared integer schema `minimum: 0`; `$ref` everywhere; no wrapper | 2026-11-25 | [ADR-0115](../adr/0115-money-cents-schema.md) |
| SC-035 | Pagination PG-3: `PaginatedMeta` + `allOf`; flat `items/total/limit/offset` per ADR-0097 | 2026-11-25 | [ADR-0116](../adr/0116-paginated-meta-schema.md) |
| SC-036 | Store filters F-A: platform/region/genre, min/maxPriceCents, sort enum; + limit/offset | 2026-11-25 | [ADR-0117](../adr/0117-store-listing-query-parameters.md) |
| SC-037 | Search Q-A: required `q` + limit/offset only; ProductCard + pagination; no store filters | 2026-11-25 | [ADR-0118](../adr/0118-search-query-parameters.md) |
| SC-038 | Checkout ops CK-1: `order_checkout_reviews_create`, `order_checkout_review_commit` | 2026-11-25 | [ADR-0119](../adr/0119-checkout-operation-ids.md) |
| SC-039 | PaymentIntent op PI-1: `payment_payment_intents_create` in `payment.yaml` only | 2026-11-25 | [ADR-0120](../adr/0120-payment-intent-operation-id.md) |
| SC-040 | Health H-1: `meta_health_live_get`, `meta_health_ready_get` in `meta.yaml` | 2026-11-25 | [ADR-0121](../adr/0121-health-operation-ids.md) |
| SC-041 | Problem Pr-1: shared RFC 9457 fields; extensions per-operation only; OPEN errors/checkoutConflicts | 2026-11-25 | [ADR-0122](../adr/0122-problem-json-schema.md) |
| SC-042 | PDP PDP-1: single response + embedded offers; thumb+full cover; offers sorted price asc | 2026-11-25 | [ADR-0123](../adr/0123-pdp-response-shape.md) |
| SC-043 | PDP metadata PD-F: ADR-0018 fields; optional developer; no listingPriceCents on product | 2026-11-25 | [ADR-0124](../adr/0124-pdp-product-metadata-fields.md) |
| SC-044 | PDP offers AV-3: `availability` in_stock/out_of_stock/inactive; all offers listed; no stock count | 2026-11-25 | [ADR-0125](../adr/0125-pdp-offer-availability-enum.md) |
| SC-045 | Shared `ProductOffer` schema in components; PDP first use; reuse only when semantics match | 2026-11-25 | [ADR-0126](../adr/0126-product-offer-schema.md) |
| SC-046 | Homepage bestSellers HB-1: `ProductCard[]`; no salesCount/rank in API | 2026-11-25 | [ADR-0127](../adr/0127-homepage-best-sellers-product-card.md) |
| SC-047 | Homepage deals HD-1: curated `ProductCard[]` with `isDeal: true`; ADR-0014; no promo engine | 2026-11-25 | [ADR-0128](../adr/0128-homepage-deals-product-card.md) |
| SC-048 | categoryShortcuts HC-1: `genre` slug + `label` only; matches store filter; no genreId/thumb | 2026-11-25 | [ADR-0129](../adr/0129-homepage-category-shortcuts.md) |
| SC-049 | Banner HBn-2: headline/cta/imageUrl + optional subheadline; `banner: null` if none; one banner MVP | 2026-11-25 | [ADR-0130](../adr/0130-homepage-banner-shape.md) |
| SC-050 | Filters MV-1: repeated query params; OpenAPI arrays form+explode; OR within filter, AND across | 2026-11-25 | [ADR-0131](../adr/0131-multi-value-filter-query-encoding.md) |
| SC-051 | Listing IV-1: 422 on any invalid filter/sort/price; no silent drop; Problem+json; min>max → 422 | 2026-11-25 | [ADR-0132](../adr/0132-store-listing-query-validation.md) |
| SC-052 | Search SQ-1: required `q`; trim; missing/blank → 422 Problem; no empty 200 or store fallback | 2026-11-25 | [ADR-0133](../adr/0133-search-query-blank-validation.md) |
| SC-053 | Search QL-2: min `q` length 2 after trim; 1 char → 422; no search for too-short input | 2026-11-25 | [ADR-0134](../adr/0134-search-query-minimum-length.md) |
| SC-054 | Search QM-2: max `q` 128 Unicode chars after trim; over limit → 422; validate before search | 2026-11-25 | [ADR-0134](../adr/0134-search-query-minimum-length.md) |
| SC-055 | Pagination PT-1: exact `total` on products + search; same semantics as count query; required in envelope | 2026-11-25 | [ADR-0135](../adr/0135-discovery-pagination-exact-total.md) |
| SC-056 | Pagination PL-3: products/search 24/48, orders 20/20; over max → 422; no clamp; envelope unchanged | 2026-11-25 | [ADR-0136](../adr/0136-pagination-limit-caps.md) |
| SC-057 | Pagination input PG-3: strict limit/offset 422; offset≥total → 200 empty items; defaults per ADR-0136 | 2026-11-25 | [ADR-0137](../adr/0137-pagination-input-validation.md) |
| SC-058 | Orders OT-1: exact `total` on GET /orders; buyer-scoped count matches list query | 2026-11-25 | [ADR-0138](../adr/0138-orders-pagination-exact-total.md) |
| SC-059 | Problem PR-2: discovery invalid-query/filter + pagination invalid-query `type` paths; 422; `errors` ext | 2026-11-25 | [ADR-0139](../adr/0139-validation-problem-type-registry.md) |
| SC-060 | Facets FE-2: Platform/Region/Genre enums in _components; $ref listing+card+shortcuts; seed+Symfony align | 2026-11-25 | [ADR-0140](../adr/0140-discovery-facet-enums.md) |
| SC-061 | Facets EM-2: frozen MVP platform/region/genre slug sets; 422 on unknown; labels separate from wire slugs | 2026-11-25 | [ADR-0141](../adr/0141-mvp-facet-enum-members.md) |
| SC-062 | Homepage HL-3: categoryShortcuts genre+label from seed/config; frozen English pairs; no frontend mapping | 2026-11-25 | [ADR-0142](../adr/0142-homepage-category-shortcut-labels.md) |
| SC-063 | Homepage HE-3: product blocks `[]` if empty; always 5 shortcuts; banner null; keys never omitted | 2026-11-25 | [ADR-0143](../adr/0143-homepage-response-empty-states.md) |
| SC-064 | PDP RD-1: `releaseDate` as ISO date `YYYY-MM-DD`; required; not UTC instant | 2026-11-25 | [ADR-0144](../adr/0144-pdp-release-date-format.md) |
| SC-065 | PDP PD-1: product platform/region/genre $ref shared Platform/Region/Genre enums | 2026-11-25 | [ADR-0145](../adr/0145-pdp-facet-field-types.md) |
| SC-066 | PDP PS-3: ProductDetail + ProductDetailResponse `{ product, offers[] }` in _components; op in discovery | 2026-11-25 | [ADR-0146](../adr/0146-pdp-openapi-schema-composition.md) |
| SC-067 | PDP UO-3: offers in_stock+out_of_stock only; hide inactive; sort price asc; revalidate at cart/checkout | 2026-11-25 | [ADR-0147](../adr/0147-pdp-offer-inclusion-policy.md) |
| SC-068 | Homepage CS-1: shared CategoryShortcut schema; genre $ref Genre; label required; categoryShortcuts[] | 2026-11-25 | [ADR-0148](../adr/0148-category-shortcut-schema.md) |
| SC-069 | Homepage HN-1: SPA `/products?genre={slug}`; no href on API; MV-1 single genre param | 2026-11-25 | [ADR-0149](../adr/0149-category-shortcut-spa-navigation.md) |
| SC-070 | Listing SO-1: ProductListSort enum in _components; sort $ref; 422 invalid-filter | 2026-11-25 | [ADR-0150](../adr/0150-product-list-sort-enum.md) |
| SC-071 | Listing SD-1: default sort name_asc; optional param; tie-break productId asc; stable pages | 2026-11-25 | [ADR-0151](../adr/0151-store-listing-sort-default-and-stability.md) |
| SC-072 | ProductCard UI-1: productId $ref UuidV4 on ProductCard (and aligned PDP path) | 2026-11-25 | [ADR-0152](../adr/0152-product-card-product-id-uuid.md) |
| SC-073 | UUID UV-1: malformed UUID → 422 `/problems/validation/invalid-uuid`; global; well-formed missing → 404 | 2026-11-25 | [ADR-0153](../adr/0153-malformed-uuid-problem-type.md) |
| SC-074 | Search SR-1: relevance desc; tie-break productId asc; no client sort; stable pagination | 2026-11-25 | [ADR-0154](../adr/0154-search-results-ordering.md) |
| SC-075 | Orders OL-1: list sort placedAt desc; tie-break orderId asc; no client sort; UTC placedAt | 2026-11-25 | [ADR-0155](../adr/0155-orders-list-ordering.md) |
| SC-076 | Orders OS-1: OrderSummary list fields; OrderStatus; no keys; no split payment/fulfillment on list | 2026-11-25 | [ADR-0156](../adr/0156-order-list-summary-schema.md) |
| SC-077 | Orders OF-1: list all buyer orders; no status filter params; include cancelled/expired | 2026-11-25 | [ADR-0157](../adr/0157-orders-list-inclusion-filter.md) |
| SC-078 | Order OD-1: OrderDetailResponse { order, lines }; snapshots; keys only if fulfilled | 2026-11-25 | [ADR-0158](../adr/0158-order-detail-response-schema.md) |
| SC-079 | Order OK-1: fulfilled lines include keys string[]; one code per unit; omit keys otherwise | 2026-11-25 | [ADR-0159](../adr/0159-order-line-digital-keys-wire-shape.md) |
| SC-080 | Order KR-3: API full plaintext keys; SPA must mask until user reveal; no reveal endpoint | 2026-11-25 | [ADR-0160](../adr/0160-order-key-reveal-ux.md) |
| SC-081 | Order OP-2: OrderDetail paymentStatus + fulfillmentStatus enums; detail only; consistent with status | 2026-11-25 | [ADR-0161](../adr/0161-order-detail-payment-fulfillment-status.md) |
| SC-082 | Order OM-1: normative OrderStatus→payment/fulfillment mapping table in ADR-0161; fixed per status | 2026-11-25 | [ADR-0161](../adr/0161-order-detail-payment-fulfillment-status.md) |
| SC-083 | Order SN-1: OrderLine includes snapshot productId UuidV4; immutable at order time | 2026-11-25 | [ADR-0162](../adr/0162-order-line-product-id-snapshot.md) |
| SC-084 | Problem ER-1: ValidationError {field,message}[]; shared; omit when not field-specific | 2026-11-25 | [ADR-0163](../adr/0163-validation-error-schema.md) |
| SC-085 | Checkout CC-1: CheckoutConflict offerId+field+optional cents; checkoutConflicts on 409 drift | 2026-11-25 | [ADR-0164](../adr/0164-checkout-conflicts-schema.md) |
| SC-086 | Checkout CT-2: review-drift vs review-consumed Problem types; conflicts only on drift | 2026-11-25 | [ADR-0165](../adr/0165-checkout-409-problem-types.md) |
| SC-087 | UUID UV-5: UuidV4 format+pattern in _components; v4/variant enforced; align Symfony | 2026-11-25 | [ADR-0166](../adr/0166-uuid-v4-openapi-schema.md) |
| SC-088 | ProductCard DC-1: optional referencePriceCents from seed only; no discountPercent in API | 2026-11-25 | [ADR-0167](../adr/0167-product-card-reference-pricing.md) |
| SC-089 | Homepage HD-2: deals block max 12 ProductCards; no dealsLimit metadata | 2026-11-25 | [ADR-0168](../adr/0168-homepage-deals-max-count.md) |
| SC-090 | Homepage HO-1: deals ordered by seed curation sequence; first 12 isDeal products | 2026-11-25 | [ADR-0168](../adr/0168-homepage-deals-max-count.md) |
| SC-091 | Catalog LC-1: exclude products with no eligible in_stock offer from list+search | 2026-11-25 | [ADR-0169](../adr/0169-catalog-listing-eligibility.md) |
| SC-092 | PDP PD-200: 200 with offers per UO-3 when not listable; 404 only unknown productId | 2026-11-25 | [ADR-0170](../adr/0170-pdp-without-purchasable-offers.md) |
| SC-093 | API PM-1: malformed UUID → 422 invalid-uuid; well-formed missing → 404 | 2026-11-25 | [ADR-0171](../adr/0171-uuid-path-validation-vs-not-found.md) |
| SC-094 | Problem NF-1: single `/problems/not-found` for 404; incl. cross-owner orders | 2026-11-25 | [ADR-0172](../adr/0172-not-found-problem-type.md) |
| SC-095 | Money MC-1: MoneyCents integer min 0; no max; $ref for *Cents fields | 2026-11-25 | [ADR-0115](../adr/0115-money-cents-schema.md) |
| SC-096 | Listing PF-1: min/maxPriceCents optional independently; open-ended range OK | 2026-11-25 | [ADR-0173](../adr/0173-store-price-filter-bounds.md) |
| SC-097 | Listing PW-2: min/maxPriceCents query params $ref MoneyCents in OpenAPI | 2026-11-25 | [ADR-0174](../adr/0174-store-price-filter-openapi-types.md) |
| SC-098 | ProductCard ID-1: isDeal required boolean on all cards; never omit when false | 2026-11-25 | [ADR-0175](../adr/0175-product-card-is-deal-required.md) |
| SC-099 | Discovery FM-1: no filter/search matches → 200 items[] total 0; not 404 | 2026-11-25 | [ADR-0176](../adr/0176-discovery-empty-filter-results.md) |
| SC-100 | Search SM-1: valid q zero hits same as FM-1 (200 empty); not 404 Problem | 2026-11-25 | [ADR-0176](../adr/0176-discovery-empty-filter-results.md) |
| SC-101 | Search SF-2: same platform/region/genre/price filters as store; q required | 2026-11-25 | [ADR-0177](../adr/0177-search-catalog-filters.md) |
| SC-102 | Search SS-3: optional sort; omitted→relevance SR-1; provided→ProductListSort | 2026-11-25 | [ADR-0178](../adr/0178-search-optional-sort.md) |
| SC-103 | Problem PO-1: CANONICAL_APP_URL + Symfony canonical_app_url; OpenAPI placeholder origin | 2026-11-25 | [ADR-0179](../adr/0179-canonical-app-url.md) |
| SC-104 | Problem PI-1: instance=canonical origin + request path + query on HTTP errors | 2026-11-25 | [ADR-0180](../adr/0180-problem-instance-uri.md) |
| SC-105 | OpenAPI PR-4: central docs/api/v1/problems.yaml; operations $ref registry types | 2026-11-25 | [ADR-0181](../adr/0181-problem-type-openapi-registry-file.md) |
| SC-106 | Acceptance AC-1: error AC rows cite operationId + status + relative problem type | 2026-11-25 | [ADR-0182](../adr/0182-acceptance-criteria-error-citations.md) |
| SC-107 | Acceptance AB-2: AC-001–004 happy-path per F-STORE/HOME/SEARCH/PRODUCT before errors | 2026-11-25 | [ADR-0183](../adr/0183-acceptance-criteria-first-batch.md) |
| SC-108 | Acceptance AE-2: AC-005–009 F-STORE filter/sort/empty success behavior before errors | 2026-11-25 | [ADR-0184](../adr/0184-acceptance-criteria-store-behavior-batch.md) |
| SC-109 | Acceptance AE-1: AC-010–019 Discovery validation Problem types per AC-1 | 2026-11-25 | [ADR-0185](../adr/0185-acceptance-criteria-discovery-errors-batch.md) |
| SC-110 | Acceptance AE-4: AC-020–024 F-SEARCH SF-2/SS-3/SM-1 success behaviors | 2026-11-25 | [ADR-0186](../adr/0186-acceptance-criteria-search-behavior-batch.md) |
| SC-111 | Acceptance AE-7: AC-025–029 F-PRODUCT UO-3/PD-200 PDP invariants | 2026-11-25 | [ADR-0187](../adr/0187-acceptance-criteria-pdp-behavior-batch.md) |
| SC-112 | Acceptance AE-5: AC-030–034 F-HOME HE-3/HO-1/HL-3 homepage invariants | 2026-11-25 | [ADR-0188](../adr/0188-acceptance-criteria-homepage-behavior-batch.md) |
| SC-113 | OpenAPI AE-6: pass 1 _components.yaml + discovery.yaml; pause AC-035+ | 2026-11-25 | [ADR-0189](../adr/0189-openapi-pass1-discovery-authoring.md) |
| SC-114 | OpenAPI BU-1: Redocly bundle openapi.root.yaml; CI artifact; no Spectral yet | 2026-11-25 | [ADR-0190](../adr/0190-openapi-redocly-bundle-ci.md) |
| SC-115 | Acceptance AE-8: AC-035–039 F-SEARCH SR-1 on five ADR-0012 seed queries | 2026-11-25 | [ADR-0191](../adr/0191-acceptance-criteria-search-relevance-batch.md) |
| SC-116 | OpenAPI BU-2: Spectral spectral:oas on modular YAML + bundle in CI | 2026-11-25 | [ADR-0192](../adr/0192-openapi-spectral-ci.md) |
| SC-117 | OpenAPI AE-6b: pass 2 identity.yaml + auth/csrf components | 2026-11-26 | [ADR-0193](../adr/0193-openapi-pass2-identity-authoring.md) |
| SC-118 | OpenAPI AE-6c: pass 3 order.yaml cart/checkout/orders + schemas | 2026-11-26 | [ADR-0194](../adr/0194-openapi-pass3-order-authoring.md) |
| SC-119 | OpenAPI AE-6d: pass 4 payment.yaml PaymentIntent create only | 2026-11-26 | [ADR-0195](../adr/0195-openapi-pass4-payment-authoring.md) |
| SC-120 | OpenAPI AE-6e: pass 5 meta.yaml health live/ready | 2026-11-26 | [ADR-0196](../adr/0196-openapi-pass5-meta-health-authoring.md) |
| SC-121 | Acceptance AE-10: AC-040–047 F-AUTH Identity ops | 2026-11-26 | [ADR-0197](../adr/0197-acceptance-criteria-auth-batch.md) |
| SC-122 | Acceptance AE-10: AC-048–058 F-CHECKOUT cart→PI | 2026-11-26 | [ADR-0198](../adr/0198-acceptance-criteria-checkout-batch.md) |
| SC-123 | Phase 6 AE-9: end spec discovery; SC/ADR/AC baseline frozen | 2026-11-26 | [ADR-0199](../adr/0199-phase-6-spec-discovery-complete.md) |
| SC-124 | Storefront **SF-1:** DB-driven shell + homepage `sections[]`; product rails via `collectionSlug`; idempotent seeds; no CMS | 2026-11-26 | [ADR-0200](../adr/0200-storefront-content-database-driven.md) |

### Storefront content (**SC-124** — approved)

- **APIs:** `GET /api/v1/storefront/shell`, `GET /api/v1/homepage` ([ADR-0202](../adr/0202-openapi-discovery-storefront-pass.md)).
- **In scope:** Nav (nested, `linkKind`), footer, homepage sections (order, title, visibility, `hideWhenEmpty`), multi-slide banners, **`product_rail`** for best sellers / deals / featured via **collection** config, category shortcuts — all from **PostgreSQL** + idempotent seeds.
- **Out of scope:** Admin/CMS UI (PR-001 unchanged).
- **Facets:** **Genre / Platform / Region** on products unchanged; nav categories are **configuration** only.
- **Frontend:** **Not started** until backend implements **AC-059–067**; React governed by **AC-068**.

## Architecture (Phase 4 — approved)

| ID | Decision | ADR |
| --- | --- | --- |
| AR-001 | 6 contexts: Identity, Catalog, Discovery, Inventory, Order, Payment | [ADR-0050](../adr/0050-bounded-contexts.md) |
| AR-002 | Domain/Application/Infrastructure/Interface + ports; Doctrine in Infrastructure | [ADR-0051](../adr/0051-context-layering-and-ports.md) |
| AR-003 | Messenger sync Command/Query handlers; no event sourcing | [ADR-0052](../adr/0052-cqrs-messenger-sync.md) |
| AR-004 | SKIP LOCKED + READ COMMITTED; no external I/O in lock TX | [ADR-0053](../adr/0053-inventory-row-locking.md) |
| AR-005 | TX1 reserve → Stripe PI → TX2 persist; TX3 compensate | [ADR-0054](../adr/0054-order-create-stripe-transactions.md) |
| AR-006 | RFC 9457 problem+json for all API errors | [ADR-0055](../adr/0055-api-problem-details.md) |
| AR-007 | Offset/limit pagination; store 24, orders 20 | [ADR-0056](../adr/0056-api-pagination.md) |
| AR-008 | DTO + domain validation split; cents; no client buyer id | [ADR-0057](../adr/0057-request-and-domain-validation.md) |
| AR-009 | Discovery read-only SQL on shared catalog tables | [ADR-0058](../adr/0058-discovery-read-access.md) |
| AR-010 | `src/{Context}/{Layer}`, App\ root; minimal Shared | [ADR-0059](../adr/0059-source-layout.md) |
| AR-011 | Application API under `/api/v1` | [ADR-0060](../adr/0060-api-v1-prefix.md) |
| AR-012 | `POST /api/webhooks/stripe`; signature + idempotent events | [ADR-0061](../adr/0061-stripe-webhook-route.md) |
| AR-013 | Payment → Order on PI success; Order → Inventory port | [ADR-0062](../adr/0062-payment-success-fulfillment-orchestration.md) |
| AR-014 | Checkout reviews in Postgres (Order context); UUIDv4 | [ADR-0063](../adr/0063-checkout-review-persistence.md) |
| AR-015 | Consume review in TX1 on commit; 409 if reused | [ADR-0064](../adr/0064-checkout-review-consumption.md) |
| AR-016 | Carts in Postgres; guest 7d inactivity cleanup | [ADR-0065](../adr/0065-cart-persistence.md) |

## Security & NFR (Phase 3 — approved)

| ID | Decision | ADR |
| --- | --- | --- |
| PR-037 | AES-256-GCM at rest; env secret; decrypt on authorized order detail only | [ADR-0036](../adr/0036-digital-key-encryption-at-rest.md) |
| PR-038 | Rate limits R1–R4, R6 + global fallback; R5 via R6 only | [ADR-0037](../adr/0037-rate-limiting-scope.md) |
| PR-039 | Symfony auto hasher; prefer Argon2id; no plaintext secrets in logs | [ADR-0038](../adr/0038-password-hashing.md) |
| PR-040 | Password 12–72; account lockout 10/15m; generic login errors | [ADR-0039](../adr/0039-password-policy-and-lockout.md) |
| PR-041 | Stateful session; same-origin; HttpOnly cookie; CSRF on mutations; no JWT | [ADR-0040](../adr/0040-stateful-session-authentication.md) |
| PR-042 | Guest cart = anonymous session; merge then session migrate | [ADR-0041](../adr/0041-guest-cart-session-identity.md) |
| PR-043 | Reset token: CSPRNG 256b; SHA-256 at rest; 60m; single use | [ADR-0042](../adr/0042-password-reset-tokens.md) |
| PR-044 | CSRF via GET /api/csrf-token; header on mutations; webhooks exempt | [ADR-0043](../adr/0043-csrf-for-spa.md) |
| PR-045 | ORDER_VIEW voter + buyer-scoped queries; cross-owner 404; auth tests | [ADR-0044](../adr/0044-order-authorization.md) |
| PR-046 | Security headers H1–H6; CSP report-only in dev; HSTS prod-only | [ADR-0045](../adr/0045-http-security-headers.md) |
| PR-047 | Stripe evt id unique store; sig verify first; 200 on duplicate | [ADR-0046](../adr/0046-stripe-webhook-idempotency-store.md) |
| PR-048 | Env secrets; fail-fast; key version; manual rotation docs | [ADR-0047](../adr/0047-secrets-management.md) |
| PR-049 | CI: S1–S4 block merge; S5 ZAP advisory | [ADR-0048](../adr/0048-ci-security-gates.md) |
| PR-050 | Session idle 30m; absolute 24h; no remember-me | [ADR-0049](../adr/0049-session-timeouts.md) |

## Inventory & payment (Phase 2 — approved)

- Reservation TTL 20m; allocate on payment; late-pay conflict → exception flow. ADR-0019.
- Key row binding: ADR-0020; DB locking design **OPEN**
- Late payment + full refund rule: ADR-0021; refund idempotency **OPEN**
- Multi-line partial fulfillment on mixed outcomes: **OPEN** (checkout create is all-or-nothing per ADR-0022)
- Review snapshot storage & 409 schema: **OPEN** (rules in ADR-0025)
- Stripe webhook mapping: ADR-0033
- Cart during `pending_payment`: ADR-0034 (edits allowed; no second checkout)

## OPEN (Phase 2+)
- Cart merge rules: ADR-0030; persistence mechanism **OPEN**
- Key reveal UX, audit logging, order/payment/fulfillment state machine details
- Stripe test doubles for PHPUnit/CI
- See also [`official-assignment-summary.md`](official-assignment-summary.md) §8