# Eneba Marketplace

Digital marketplace for game keys: a React storefront, a Symfony JSON API for buyers, and a Symfony admin panel for catalog, CMS, inventory, and operations. Catalog and storefront content are managed in admin (no automatic catalog seeds). Buyers browse public discovery APIs, use a session-backed guest or signed-in cart, check out with **Stripe Hosted Checkout**, and receive encrypted digital keys after payment.

**Further reading:** [GLOSSARY.md](GLOSSARY.md) (domain terms), [docs/requirements/product-requirements.md](docs/requirements/product-requirements.md), [docs/api/README.md](docs/api/README.md) (OpenAPI contract), [`.specstory/history/`](.specstory/history/) (SpecStory: AI prompts and agent session transcripts for this repo).

---

## Table of contents

1. [Project overview](#1-project-overview)
2. [Technology stack](#2-technology-stack)
3. [Architecture](#3-architecture)
4. [Services and URLs](#4-services-and-urls)
5. [API documentation](#5-api-documentation)
6. [Database](#6-database)
7. [Authentication and authorization](#7-authentication-and-authorization)
8. [Payment flow](#8-payment-flow)
9. [Inventory and orders](#9-inventory-and-orders)
10. [RabbitMQ and background jobs](#10-rabbitmq-and-background-jobs)
11. [Email](#11-email)
12. [Docker setup](#12-docker-setup)
13. [Environment configuration](#13-environment-configuration)
14. [Development and testing](#14-development-and-testing)

---

## 1. Project overview

### Purpose

Provide an Eneba-style marketplace MVP focused on **checkout**, **inventory allocation**, **concurrency-safe key reservation**, and **secure key delivery** for PC/console game keys (single currency EUR, integer cents).

### Main features

| Area | Capabilities |
| --- | --- |
| **Storefront** | Home, product listing/search (PostgreSQL `pg_trgm`), PDP, database-driven navigation/footer/homepage |
| **Buyer identity** | Register, login/logout, password reset; PHP session + CSRF for mutating API calls |
| **Cart & checkout** | Guest cart (session); signed-in buyer required to review/commit; price snapshot and drift detection |
| **Payments** | Stripe Hosted Checkout Sessions; webhooks + optional client confirm fallback |
| **Fulfillment** | Reserve specific digital keys on order create; allocate on paid; encrypted at rest |
| **Admin** | Products, offers, key import, orders/buyers, CMS (SEO, media, banners, navigation, footer), RBAC |

### High-level architecture

```mermaid
flowchart LR
  Browser["Browser"]
  Nginx["nginx :80 / :8080"]
  FE["frontend Vite :5173"]
  BE["backend PHP-FPM API"]
  ADM["admin PHP-FPM"]
  WK["backend-worker"]
  PG[("PostgreSQL")]
  RD[("Redis")]
  MQ[("RabbitMQ")]
  MP["Mailpit"]

  Browser --> Nginx
  Nginx -->|"/ except /api /media"| FE
  Nginx -->|"/api/* /media/*"| BE
  Nginx -->|":8080"| ADM
  BE --> PG
  ADM --> PG
  BE --> RD
  BE --> MQ
  WK --> MQ
  WK --> PG
  BE --> MP
  WK --> MP
  FE -->|proxy /api /media| Nginx
```

---

## 2. Technology stack

| Layer | Technologies | Role |
| --- | --- | --- |
| **Frontend** | React 19, React Router 7, TypeScript, Vite 8, Vitest, Testing Library, oxlint | SPA storefront; dev server with `/api` and `/media` proxy |
| **Backend API** | PHP 8.2+ (Docker **8.4** FPM), Symfony 7.2, Doctrine ORM 3, Stripe PHP SDK 17 | REST `/api/v1`, webhooks, commerce domain |
| **Admin** | PHP 8.4 FPM, Symfony 7.2, Twig, Stimulus, Symfony Forms, AWS SDK (R2 settings) | Server-rendered admin + small JSON APIs for catalog/media |
| **Shared persistence** | `packages/persistence` (Composer path package) | Doctrine entities for catalog, storefront, CMS, identity, orders, inventory, payment inbox |
| **Database** | PostgreSQL **18** | Primary data store; trigram product search |
| **Cache** | Redis 7 (optional via `REDIS_URL`) | App cache; tag-aware `cache.storefront_shell` for shell payload |
| **Messaging** | RabbitMQ 3.13, Symfony Messenger, AMQP transport, Scheduler | Async webhooks, mail, reservation sweeps |
| **Email** | Symfony Mailer, Mailpit (dev) | Password reset; async via Messenger `mail` transport |
| **Reverse proxy** | nginx 1.27 | Routes storefront vs API vs admin |
| **Containers** | Docker Compose (`compose.yaml`) | Full local stack |
| **API contract** | OpenAPI 3.1 modular specs, Redocly bundle, Spectral | Contract-first docs under `docs/api/` |

---

## 3. Architecture

### Repository layout

| Path | Description |
| --- | --- |
| `frontend/` | React storefront |
| `backend/` | Buyer-facing JSON API (no Doctrine migrations) |
| `admin/` | Admin UI, **all** schema migrations (`admin/migrations/`) |
| `packages/persistence/` | Shared entities and inventory crypto helpers |
| `docker/` | PHP-FPM image, nginx config, Postgres upgrade scripts |
| `docs/` | ADRs, OpenAPI, ops runbooks, requirements |
| `var/media/` | Bind-mounted local media storage (shared by backend + admin) |
| `compose.yaml` | Root full-stack Compose file |

### Communication patterns

- **Browser → storefront:** `http://localhost/` → nginx proxies to Vite (`frontend:5173`).
- **Browser → API:** Same origin via nginx (`http://localhost/api/...`) or Vite dev proxy when running frontend on the host.
- **Browser → admin:** `http://localhost:8080/` → nginx → `admin:9000` (PHP-FPM).
- **Backend ↔ PostgreSQL:** Doctrine; entities mapped from `packages/persistence`.
- **Backend ↔ Redis:** Symfony cache (storefront shell when `REDIS_URL` is set).
- **Backend ↔ RabbitMQ:** Messenger transports `webhooks`, `mail`, `reservations`, `failed`; worker also runs Symfony Scheduler (`scheduler_default`).
- **Stripe → backend:** `POST /api/webhooks/stripe` (signature verification, inbox + async processing).

### Backend domain modules (under `backend/src/`)

Discovery, Identity, Order, Payment, Catalog (read helpers), Messaging, Schedule — controllers are thin; business logic lives in `*/Application/` services.

### Admin surface

HTML routes under paths like `/catalog/*`, `/commerce/*`, `/homepage/*`, `/navigation`, `/footer`, `/seo`, `/media`, `/settings/*`, plus JSON helpers at `/api/catalog/products` and `/media/api/*` (session-authenticated admin users).

---

## 4. Services and URLs

### Host-accessible (root `compose.yaml`)

| URL | Service | Notes |
| --- | --- | --- |
| [http://localhost](http://localhost) | **Storefront + public API** | nginx `:80` — `/` → Vite; `/api/*`, `/media/*` → backend |
| [http://localhost:8080](http://localhost:8080) | **Admin panel** | nginx second server block |
| [http://localhost:8025](http://localhost:8025) | **Mailpit UI** | Captures SMTP from backend/worker |

### Internal only (Docker network)

| Service | Hostname | Port | Purpose |
| --- | --- | --- | --- |
| `postgres` | `postgres` | 5432 | Database |
| `redis` | `redis` | 6379 | Cache |
| `rabbitmq` | `rabbitmq` | 5672 (AMQP), 15672 (management UI) | **Not published** on root compose |
| `mailpit` | `mailpit` | 1025 (SMTP) | Used as `MAILER_DSN=smtp://mailpit:1025` |
| `backend` | `backend` | 9000 (FPM) | No host port |
| `admin` | `admin` | 9000 (FPM) | No host port |
| `frontend` | `frontend` | 5173 | Reached via nginx only |
| `backend-worker` | `backend-worker` | — | `messenger:consume` |

To expose RabbitMQ management on the host during **non-Docker PHP** work, use `backend/compose.override.yaml` (maps `5672` and `15672`) with `docker compose -f backend/compose.yaml up -d` — see [docs/ops/messenger-workers.md](docs/ops/messenger-workers.md) (note: prefer root compose for the full app).

### API base URL (Docker)

- Storefront-integrated: **`http://localhost/api/v1/...`**
- Media: **`http://localhost/media/{storageKey}`**

---

## 5. API documentation

### OpenAPI / Swagger

| Resource | Location |
| --- | --- |
| Module specs | `docs/api/v1/*.yaml` |
| Composition root | [docs/api/openapi.root.yaml](docs/api/openapi.root.yaml) |
| Bundled artifact | [docs/api/dist/openapi.bundled.yaml](docs/api/dist/openapi.bundled.yaml) |
| Verify locally | `cd docs/api && npm ci && npm run verify` |
| Stripe webhook (non-OpenAPI) | [docs/api/webhooks/stripe.md](docs/api/webhooks/stripe.md) |

Contract errors use **RFC 9457** `application/problem+json`.

### Implemented buyer API (`backend/`)

All JSON routes below are served through nginx at `http://localhost` unless noted.

**Legend — Auth**

- **Public:** no session required.
- **Session:** Symfony session cookie (`cookie_samesite=lax`); guest or buyer.
- **Buyer:** signed-in `Buyer` required.
- **CSRF:** mutating requests need header `X-CSRF-Token` from `GET /api/v1/csrf-token` (token id `buyer_api`). Webhooks exempt.

#### Discovery & media

| Method | Path | Auth | Purpose |
| --- | --- | --- | --- |
| `GET` | `/api/v1/homepage` | Public | Homepage aggregate |
| `GET` | `/api/v1/storefront/shell` | Public | Navigation, footer, shell cache |
| `GET` | `/api/v1/storefront/shell/revision` | Public | Shell cache revision (poll after admin edits) |
| `GET` | `/api/v1/storefront/meta` | Public | SEO defaults and per-page meta |
| `GET` | `/api/v1/products` | Public | Faceted product listing |
| `GET` | `/api/v1/search/products` | Public | Trigram search |
| `GET` | `/api/v1/products/{productId}` | Public | Product detail + offers |
| `GET` | `/media/{storageKey}` | Public | Media bytes / redirects (path may include slashes) |

#### Identity

| Method | Path | Auth | CSRF | Purpose |
| --- | --- | --- | --- | --- |
| `GET` | `/api/v1/csrf-token` | Public | — | Issue CSRF token |
| `GET` | `/api/v1/auth/session` | Session | — | Current buyer or `204` if anonymous |
| `POST` | `/api/v1/auth/register` | Public | Yes | Create buyer + session |
| `POST` | `/api/v1/auth/login` | Public | Yes | Start session |
| `POST` | `/api/v1/auth/logout` | Session | Yes | End session |
| `POST` | `/api/v1/auth/password-reset/request` | Public | Yes | Email reset link (no email enumeration) |
| `POST` | `/api/v1/auth/password-reset/confirm` | Public | Yes | Set new password from token |

#### Cart & checkout

| Method | Path | Auth | CSRF | Purpose |
| --- | --- | --- | --- | --- |
| `GET` | `/api/v1/cart` | Session (guest OK) | — | Current cart |
| `POST` | `/api/v1/cart/lines` | Session (guest OK) | Yes | Add line |
| `PATCH` | `/api/v1/cart/lines/{offerId}` | Session (guest OK) | Yes | Update quantity |
| `DELETE` | `/api/v1/cart/lines/{offerId}` | Session (guest OK) | Yes | Remove line |
| `POST` | `/api/v1/checkout/reviews` | **Buyer** | Yes | Start checkout review |
| `POST` | `/api/v1/checkout/reviews/{reviewId}/commit` | **Buyer** | Yes | Commit review → create `pending_payment` order + reserve keys |
| `GET` | `/api/v1/orders` | **Buyer** | — | Order list (no keys) |
| `GET` | `/api/v1/orders/{orderId}` | **Buyer** | — | Order detail (keys when fulfilled) |

#### Payment

| Method | Path | Auth | CSRF | Purpose |
| --- | --- | --- | --- | --- |
| `POST` | `/api/v1/orders/{orderId}/checkout-sessions` | **Buyer** | Yes | Create/idempotent Stripe Hosted Checkout Session |
| `POST` | `/api/v1/orders/{orderId}/checkout-sessions/confirm` | **Buyer** | Yes | Verify paid session via Stripe API (fallback if webhooks lag) |
| `POST` | `/api/webhooks/stripe` | **Stripe signature** | — | Ingest webhook events (not `/api/v1`) |

### OpenAPI vs implementation gaps (verified)

| Item | OpenAPI module | Implemented in `backend/` |
| --- | --- | --- |
| `GET /api/v1/health/live` | `docs/api/v1/meta.yaml` | **No** — spec only |
| `GET /api/v1/health/ready` | `docs/api/v1/meta.yaml` | **No** — spec only |
| `GET /api/v1/auth/session` | `identity.yaml` | **Yes** — not in `openapi.root.yaml` refs |
| `GET /api/v1/storefront/shell/revision` | `discovery.yaml` | **Yes** — not in `openapi.root.yaml` refs |
| `POST .../checkout-sessions/confirm` | — | **Yes** — not in OpenAPI modules yet |
| `GET /media/{storageKey}` | — | **Yes** — documented here only |

`docs/api/v1/catalog.yaml` and `inventory.yaml` are stubs (no public HTTP in MVP).

### Admin JSON API (admin app, port 8080)

Session cookie + admin login required.

| Method | Path | Purpose |
| --- | --- | --- |
| `GET` / `POST` | `/api/catalog/products` | List / create products |
| `GET` / `PUT`/`PATCH` / `DELETE` | `/api/catalog/products/{id}` | CRUD |
| `GET` | `/media/api` | List media |
| `POST` | `/media/api/upload` | Upload |
| `GET` | `/media/api/resolve-url` | Resolve public URL |
| `GET` / `PATCH` / `DELETE` | `/media/api/{id}` | Show / update / delete |

All other admin behavior is **HTML form** routes (see grep `admin/src/Controller`).

---

## 6. Database

### Configuration

- **Engine:** PostgreSQL 18 (`postgres:18-alpine` in root compose).
- **Default database (compose):** `eneba`, user `eneba_user` (override via env — see [.env.docker.example](.env.docker.example)).
- **Persistence volume:** `postgres_data_v18` (see [docs/ops/postgresql-18-migration.md](docs/ops/postgresql-18-migration.md) for PG16 → 18).
- **Migrations:** **Only** in `admin/migrations/` (15 migration classes at time of writing). History table: `doctrine_migration_versions_admin`.
- **Apply migrations:**
  - Docker: automatic on **backend** container start when `RUN_MIGRATIONS=1` (entrypoint runs `admin` console migrate).
  - Manual: `cd admin && php bin/console doctrine:migrations:migrate --no-interaction`
- **Backend:** no migrations; see [backend/migrations/README.md](backend/migrations/README.md).

### Main data domains (entities in `packages/persistence`)

| Domain | Tables / concepts |
| --- | --- |
| **Catalog** | `Product`, `Offer`, facets, listing price helpers |
| **Inventory** | `DigitalKey` (encrypted), stock counters, reservation states |
| **Identity** | `Buyer`, `PasswordResetToken` |
| **Order** | `Cart`, `CartLine`, `CheckoutReview`, `CommerceOrder`, `OrderLine` |
| **Payment** | `StripeWebhookEvent` inbox |
| **Storefront** | Navigation, footer, homepage sections/banners/category nav, collections, shell cache meta |
| **CMS** | Media assets, site settings, SEO global/pages, encrypted settings (e.g. Cloudflare R2) |
| **Admin** | `admin_user` (admin app entity, not in persistence package) |

---

## 7. Authentication and authorization

### Storefront buyers (backend)

- **Mechanism:** Symfony **session** (not JWT). `stateless: false` on API firewall; login persists serialized security token in session.
- **Passwords:** Argon2id on `Buyer`.
- **CSRF:** Header `X-CSRF-Token` on `POST`/`PATCH`/`DELETE` mutating routes (except Stripe webhook).
- **Guest cart:** Session-backed cart when no buyer is authenticated; merge rules on login/register.
- **Checkout / orders / payment:** Buyer must be authenticated (`CheckoutAuthException` → problem response).

### Admin users (admin)

- **Mechanism:** Form login at `/login`, CSRF on login form, session cookie.
- **Roles:** `ROLE_SUPER_ADMIN`, `ROLE_ADMIN`, `ROLE_CONTENT_MANAGER`, `ROLE_SEO_MANAGER` (hierarchy in `admin/config/packages/security.yaml`).
- **Enforcement:** `#[IsGranted(...)]` on controllers; commerce/inventory requires `ROLE_ADMIN`; most CMS requires `ROLE_CONTENT_MANAGER`; `/system` requires `ROLE_SUPER_ADMIN`.
- **Create first admin:**

```bash
# Docker
docker compose exec admin php /workspace/admin/bin/console app:admin:create-user

# Host PHP (WSL / local)
cd admin && php bin/console app:admin:create-user
```

Optional flags: `--email=`, `--role=`, `--password=`. Password reset for existing admins: `app:admin:reset-password`.

### Stripe webhooks

- Firewall `webhooks`: `security: false`; authenticity via **`Stripe-Signature`** and `STRIPE_WEBHOOK_SECRET` (or `STRIPE_WEBHOOK_ALLOW_UNSIGNED=true` only for controlled dev — default `false`).

### Key encryption

- `KEY_ENCRYPTION_SECRET` must match between **admin** (key import) and **backend** (fulfillment/reveal). Stored keys use helpers in `packages/persistence` (`DigitalKeyEncryption`).

---

## 8. Payment flow

End-to-end flow (Stripe **Hosted Checkout**):

1. Buyer signs in and builds a cart (guest cart allowed until checkout).
2. `POST /api/v1/checkout/reviews` → `POST .../commit` creates a **`pending_payment`** order, snapshots line prices, **reserves** concrete digital key rows.
3. `POST /api/v1/orders/{orderId}/checkout-sessions` creates (or returns) a Checkout Session; buyer redirects to Stripe.
4. On success, Stripe sends `checkout.session.completed` to `POST /api/webhooks/stripe`:
   - Signature verified → event stored in `stripe_webhook_event` → `ProcessStripeWebhookMessage` queued → worker runs `StripeWebhookProcessor`.
5. **Fallback:** Storefront success page calls `POST .../checkout-sessions/confirm` with `checkoutSessionId` to retrieve session from Stripe API when webhooks are delayed.
6. Paid + inventory OK → order **`fulfilled`**, keys available on order detail; failures follow ADR-defined refund/conflict paths (covered in PHPUnit).

**Configuration:** `STRIPE_SECRET_KEY`, `STRIPE_WEBHOOK_SECRET`, `FRONTEND_BASE_URL` (success/cancel URLs), `CANONICAL_APP_URL`. Without `STRIPE_SECRET_KEY` in `dev`, create-session returns **503** (tests use `TestStripePaymentGateway`).

**Local webhook forwarding (host API on port 8000):**

```powershell
.\scripts\stripe-webhook-forward.ps1 -BackendUrl http://127.0.0.1:8000
```

For Docker nginx API use `http://localhost` as the forward target. Details: [docs/ops/stripe-test-payments.md](docs/ops/stripe-test-payments.md).

---

## 9. Inventory and orders

| Concept | Behavior |
| --- | --- |
| **Offers** | Per-seller price + stock derived from available digital keys |
| **Cart lines** | Qty 1–5 per offer, capped by stock; validation on add/update |
| **Checkout review** | TTL and drift detection; `409` when cart/pricing changed |
| **Reservation** | On commit, specific keys move available → reserved; TTL for `pending_payment` |
| **Expiration** | Scheduler enqueues `ScanExpiredReservationsMessage` every **1 minute**; worker releases keys and cancels unpaid orders |
| **Allocation** | On verified payment, reserved → allocated; buyer sees plaintext keys only on authorized order detail |
| **Admin import** | Commerce → Inventory: paste keys (encrypted); `sync-all` refreshes offer availability |

Admin can cancel pending orders or delete orders (returns inventory per admin commerce rules). See [docs/verification/admin-commerce-2026-11-28.md](docs/verification/admin-commerce-2026-11-28.md).

---

## 10. RabbitMQ and background jobs

Configured in [backend/config/packages/messenger.yaml](backend/config/packages/messenger.yaml).

### Transports and queues

| Transport | RabbitMQ exchange / queue | Messages |
| --- | --- | --- |
| `webhooks` | `marketplace.webhooks` | `ProcessStripeWebhookMessage` |
| `mail` | `marketplace.mail` | `Symfony\Component\Mailer\Messenger\SendEmailMessage` |
| `reservations` | `marketplace.reservations` | `ScanExpiredReservationsMessage` |
| `failed` | `marketplace.failed` (fanout) | Failed message dead-letter |
| `scheduler_default` | Symfony Scheduler | Recurring reservation scan trigger |
| `sync` | In-process | Tests / fallback |

**DSN (compose):** `amqp://marketplace:marketplace_dev_only@rabbitmq:5672/%2f/messages`

### Worker container

`backend-worker` command:

```text
php bin/console messenger:consume webhooks mail reservations scheduler_default -vv --time-limit=3600 --memory-limit=256M
```

Restarts hourly via `--time-limit`; Compose `restart: unless-stopped`.

### Retries

Per-transport exponential backoff (`max_retries`, `delay`, `multiplier`, `max_delay` in `messenger.yaml`).

### Inspect failures

```bash
docker compose exec backend-worker php /workspace/backend/bin/console messenger:failed:show
docker compose exec backend-worker php /workspace/backend/bin/console messenger:failed:retry
```

In `test` env, AMQP transports are replaced with `sync://` / `in-memory://`.

---

## 11. Email

- **Mailer DSN (compose):** `smtp://mailpit:1025`
- **From address:** `MAILER_FROM` (default `noreply@example.test`)
- **Flow:** `BuyerAuthService` sends password reset synchronously via `MailerInterface`; Mailer is wired to **Messenger bus**, so delivery is handled on the **`mail`** queue when AMQP is configured.
- **View messages:** [http://localhost:8025](http://localhost:8025)
- Reset links use `FRONTEND_BASE_URL` + `/reset-password?token=...`

---

## 12. Docker setup

### Compose file

Root [compose.yaml](compose.yaml) defines: `postgres`, `redis`, `rabbitmq`, `mailpit`, `backend`, `admin`, `backend-worker`, `nginx`, `frontend`.

### Volumes

| Volume | Mount |
| --- | --- |
| `postgres_data_v18` | PostgreSQL data |
| `redis_data` | Redis |
| `rabbitmq_data` | RabbitMQ |
| `frontend_node_modules` | Named volume for Node modules |
| `./backend`, `./admin`, `./frontend`, `./packages/persistence`, `./var/media` | Bind mounts |

### Networks

Default Compose network; services discover each other by **service name** (`postgres`, `redis`, `rabbitmq`, etc.).

### Environment injection

Backend-related services share `DATABASE_URL`, `REDIS_URL`, `MESSENGER_TRANSPORT_DSN`, `MAILER_*`, Stripe and media settings (see [.env.docker.example](.env.docker.example)). Copy to repo-root `.env` for Compose variable substitution.

### Common commands

**Windows (PowerShell) or WSL Ubuntu — from repository root:**

```bash
# Start full stack (build images)
docker compose up -d --build

# Follow logs
docker compose logs -f nginx backend backend-worker

# Stop (preserve DB volumes)
docker compose stop

# Rebuild one service
docker compose up -d --build backend

# Shell into admin
docker compose exec admin sh

# Run migrations manually (if RUN_MIGRATIONS=0)
docker compose exec admin php /workspace/admin/bin/console doctrine:migrations:migrate --no-interaction
```

### Use host PostgreSQL instead of container

See [compose.host-db.example.yaml](compose.host-db.example.yaml) and [docs/ops/docker-compose.md](docs/ops/docker-compose.md).

### PHP image entrypoint

[docker/php/docker-entrypoint.sh](docker/php/docker-entrypoint.sh) reinstalls Composer path package if bind mounts break `vendor`, and runs **admin migrations** when `backend`/`admin` FPM starts with `RUN_MIGRATIONS=1`.

---

## 13. Environment configuration

Never commit real secrets. Use `.env.local` (gitignored) for overrides.

### Repository root (Docker Compose)

Copy [.env.docker.example](.env.docker.example) → `.env`:

| Variable | Example | Purpose |
| --- | --- | --- |
| `APP_ENV` | `dev` | Symfony environment |
| `APP_SECRET` | `change-me-in-env` | Symfony secret |
| `POSTGRES_DB` / `USER` / `PASSWORD` | `eneba` / `eneba_user` / `EnebaPass123` | Postgres container |
| `RABBITMQ_USER` / `PASSWORD` | `marketplace` / `marketplace_dev_only` | RabbitMQ |
| `CANONICAL_APP_URL` | `http://localhost` | Public site URL (media, links) |
| `FRONTEND_BASE_URL` | `http://localhost` | Reset email + Stripe return URLs in Docker |
| `KEY_ENCRYPTION_SECRET` | long random string | Digital key encryption (**match admin**) |
| `MAILER_FROM` | `noreply@example.test` | Email From |
| `STRIPE_SECRET_KEY` | `sk_test_...` | Stripe API |
| `STRIPE_WEBHOOK_SECRET` | `whsec_...` | Webhook verification |
| `STRIPE_WEBHOOK_ALLOW_UNSIGNED` | `false` | Dev only; do not use in production |

Compose sets `DATABASE_URL`, `REDIS_URL`, `MESSENGER_TRANSPORT_DSN`, and `MAILER_DSN` for containers — you normally do not duplicate those in root `.env` unless overriding.

### `backend/.env` + `.env.local`

See [backend/.env.example](backend/.env.example). Important keys:

| Variable | Local (non-Docker) example | Notes |
| --- | --- | --- |
| `DATABASE_URL` | `postgresql://eneba_user:...@127.0.0.1:5432/eneba?serverVersion=18` | Shared DB with admin |
| `REDIS_URL` | `redis://127.0.0.1:6379` | Optional; empty skips Redis cache config |
| `MESSENGER_TRANSPORT_DSN` | `amqp://marketplace:...@127.0.0.1:5672/%2f/messages` | Requires RabbitMQ |
| `MAILER_DSN` | `smtp://127.0.0.1:1025` | With Mailpit from `backend/compose.override.yaml` |
| `MEDIA_STORAGE_DIR` | `%kernel.project_dir%/../var/media` | Shared with admin |
| `MEDIA_PUBLIC_BASE_URL` | `http://localhost` or `http://127.0.0.1:8000` | Must match how browsers load media |
| `FRONTEND_BASE_URL` | `http://localhost:5173` | Host dev Vite port |

### `admin/.env` + `.env.local`

| Variable | Purpose |
| --- | --- |
| `DATABASE_URL` | Same PostgreSQL as backend |
| `APP_SECRET` | Symfony secret |
| `SETTING_ENCRYPTION_KEY` | Optional; CMS secret JSON fields (falls back to `APP_SECRET`) |
| `MEDIA_STORAGE_DIR` / `MEDIA_PUBLIC_BASE_URL` / `MEDIA_MAX_UPLOAD_BYTES` | Media uploads |
| `KEY_ENCRYPTION_SECRET` | Must match backend |

### `frontend/.env`

| Variable | Purpose |
| --- | --- |
| `VITE_API_PROXY_TARGET` | Set to `http://nginx:80` in Docker; `http://127.0.0.1:8000` for local API |
| `VITE_STRIPE_PUBLISHABLE_KEY` | Optional in `.env.example`; **not required** for Hosted Checkout (buyer leaves the site) |

---

## 14. Development and testing

### Prerequisites

- **Docker Desktop** (Windows) or Docker in WSL2 — recommended for full stack.
- Alternatively: PHP 8.2+, Composer, Node 22+, PostgreSQL 18, Redis, RabbitMQ, Mailpit for partial host-native workflows.

### Quick start (Docker — recommended)

```bash
cp .env.docker.example .env
# Edit .env if needed (Stripe, secrets)

docker compose up -d --build
# Open http://localhost and http://localhost:8080
```

Create an admin user (first time):

```bash
docker compose exec admin php /workspace/admin/bin/console app:admin:create-user
```

### Host-native split stack (example)

```bash
# Infrastructure only (publishes 5432, 6379, 5672, 15672, Mailpit per override)
cd backend
docker compose up -d

# Terminal: API
cd backend && php -S 127.0.0.1:8000 -t public
# or: symfony server:start -d

# Terminal: worker
cd backend && php bin/console messenger:consume webhooks mail reservations scheduler_default -vv

# Terminal: storefront
cd frontend && npm ci && npm run dev

# Terminal: admin
cd admin && php -S 127.0.0.1:8080 -t public
```

### Tests

| Suite | Command |
| --- | --- |
| Backend PHPUnit | `cd backend && php bin/phpunit` |
| Backend Postgres integration | `cd backend && php bin/phpunit -c phpunit.postgresql.xml.dist` (requires DB) |
| Admin PHPUnit | `cd admin && php bin/phpunit` |
| Frontend Vitest | `cd frontend && npm run test` |
| Frontend build | `cd frontend && npm run build` |
| OpenAPI bundle + lint | `cd docs/api && npm ci && npm run verify` |

### Logs and troubleshooting

```bash
# Container logs
docker compose logs -f backend backend-worker nginx

# Symfony console inside backend
docker compose exec backend php /workspace/backend/bin/console about

# Clear Symfony cache (host)
cd backend && php bin/console cache:clear
```

| Symptom | Check |
| --- | --- |
| 503 Stripe not configured | Set `STRIPE_SECRET_KEY` in backend env |
| Webhooks not processing | `backend-worker` running; RabbitMQ healthy; `STRIPE_WEBHOOK_SECRET` matches CLI |
| Keys won’t decrypt | `KEY_ENCRYPTION_SECRET` identical in admin and backend |
| CSRF failures on API | Call `GET /api/v1/csrf-token`, send `X-CSRF-Token` on mutating requests, preserve session cookie |
| Migrations | Run from **admin** app; backend has none |
| Composer `marketplace/persistence` missing in container | Entrypoint runs `composer install` when path vendor is broken (Windows bind mounts) |

### Maintenance

```bash
# Doctrine schema validation (admin)
cd admin && php bin/console doctrine:schema:validate

# List migrations status
cd admin && php bin/console doctrine:migrations:status
```

**Do not** run catalog seed/fixture commands expecting demo data — catalog is managed via admin ([ADR-0205](docs/adr/0205-no-automatic-catalog-seeds.md)).

### Further ops docs

- [docs/ops/ci-cd-deployment.md](docs/ops/ci-cd-deployment.md) — GitHub Actions CI/CD and Hetzner VPS deploy
- [docs/ops/docker-compose.md](docs/ops/docker-compose.md)
- [docs/ops/messenger-workers.md](docs/ops/messenger-workers.md)
- [docs/ops/stripe-test-payments.md](docs/ops/stripe-test-payments.md)
- [docs/ops/postgresql-18-migration.md](docs/ops/postgresql-18-migration.md)
- [docs/ops/production-readiness.md](docs/ops/production-readiness.md)

---

## Documentation summary (this pass)

### Documented from code and config

- Full root **Docker Compose** topology, volumes, ports (host vs internal), worker command, migration entrypoint behavior.
- **nginx** routing: `:80` storefront/API/media, `:8080` admin.
- All **implemented** backend HTTP routes (controllers under `backend/src/Controller`).
- Admin HTML route map (high level) and **JSON** admin APIs.
- **OpenAPI** layout, bundle path, and verify command.
- **PostgreSQL 18**, single migration source in `admin/`, entity domains in `packages/persistence`.
- Buyer session + CSRF + admin form login RBAC.
- **Stripe** Hosted Checkout, webhook ingestion, confirm fallback, env vars.
- Cart, checkout, reservation, scheduler, fulfillment concepts aligned with services.
- **Messenger** transports, queues, retries, failed transport, worker consumption.
- **Mailpit** and password-reset mail flow.
- **Environment** variables from `.env.docker.example`, `backend/.env.example`, and compose `environment` blocks (no real secrets copied).

### Could not verify or known gaps

| Topic | Notes |
| --- | --- |
| `GET /api/v1/health/live` and `/ready` | Defined in OpenAPI only; **no** backend controller found |
| `POST .../checkout-sessions/confirm` | Implemented; **not** in modular OpenAPI / bundled root refs |
| `GET /api/v1/auth/session`, `GET /api/v1/storefront/shell/revision` | Implemented; present in module YAML but **omitted** from `openapi.root.yaml` composition |
| Symfony **rate limiter** | Package installed; **no** `rate_limiter` config or usage in `backend/src` or `backend/config` |
| `frontend/.env.example` Stripe publishable key | Documented as optional; Hosted Checkout path does not require it in current frontend |
| Exact PHPUnit test counts in CI | Local docs cite 38 backend / 27 admin tests in verification notes; counts may change — run `php bin/phpunit` to confirm |
| RabbitMQ management on root compose | **15672 not published**; only exposed via `backend/compose.override.yaml` for partial infra |
| `docs/ops/messenger-workers.md` | References `backend/compose.yaml` service name `database` and management URL — accurate for **backend-only** compose, not root compose service names (`postgres`) |

If you extend health checks or align OpenAPI with confirm/session/revision endpoints, update `docs/api/openapi.root.yaml` and regenerate `docs/api/dist/openapi.bundled.yaml` with `npm run verify`.