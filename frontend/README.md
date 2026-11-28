# Storefront UI (React + Vite)

Scope: storefront shell, catalog, **auth**, **cart**, **checkout** (review/commit + Stripe PI), and **orders** UI. Stock requires `inventory_digital_key` rows in the database (manage catalog and keys via admin; PHPUnit uses isolated test fixtures).

## Dev

1. Start API (from `backend/`):

```bash
symfony server:start -d --port=8000
# or: php -S 127.0.0.1:8000 -t public
```

Ensure PostgreSQL is migrated (`admin/`: `doctrine:migrations:migrate`) and populate catalog, storefront, and inventory via the admin panel.

2. Frontend:

```bash
npm install
npm run dev
```

Vite proxies `/api` → `http://127.0.0.1:8000`.

## Build

```bash
npm run build
```

## Data sources

| UI | API |
| --- | --- |
| Header nav, footer | `GET /api/v1/storefront/shell` (managed in admin **Header navigation**; no hardcoded menu items) |
| Homepage sections | `GET /api/v1/homepage` |

No menu labels, rails, banners, or shortcuts are hardcoded in React.