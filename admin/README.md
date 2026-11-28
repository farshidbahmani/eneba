# Admin Panel (Symfony)

Independent Symfony **7.2** application for managing storefront content (ADR-0203). Shares PostgreSQL and `marketplace/persistence` entities with `backend/`.

## Setup

```bash
cd admin
composer install
cp .env .env.local   # optional: APP_SECRET, DATABASE_URL override
```

**PostgreSQL only.** Default `DATABASE_URL` matches `backend/` (`127.0.0.1:5432`, `eneba_marketplace`). Set the `postgres` password in `admin/.env.local` (same as `backend/.env.local`). One-time setup: `../backend/scripts/setup-dev-database.ps1` (requires `PGPASSWORD`).

## Database migrations (all DDL)

**Every** schema change — `catalog_*`, `storefront_*`, `admin_*`, CMS — lives in `admin/migrations/`:

```bash
php bin/console doctrine:migrations:migrate --no-interaction
```

History table: `doctrine_migration_versions_admin` (see ADR-0203).

Extensible CMS configuration lives in the `setting` table (JSONB, one row per section). Default `general` and `cloudflare_r2` sections are created on first migration. Super-admins can edit R2 credentials at **System → Cloudflare R2** (`/settings/cloudflare-r2`); secrets are encrypted at rest.

Catalog, storefront, and inventory data are managed via the admin UI (no demo-data console commands).

## Create the first administrator

No credentials are committed to git. After migrations:

```bash
php bin/console app:admin:create-user
```

Non-interactive (password min 12 characters):

```bash
php bin/console app:admin:create-user --email=you@example.test --role=ROLE_SUPER_ADMIN --password='your-secure-password'
```

**PowerShell** (from repo root; omit `-Password` to let the command prompt):

```powershell
.\admin\scripts\create-admin-user.ps1 -Email admin@admin.com -Role ROLE_SUPER_ADMIN -Password 'your-secure-password'
```

Alternatively set `$env:ADMIN_BOOTSTRAP_PASSWORD` and omit `-Password`. On Unix, use `admin/scripts/create-admin-user.sh --email=...`.

**Forgot password** (existing account):

```bash
php bin/console app:admin:reset-password --email=admin@admin.com --password='your-new-password'
```

```powershell
.\admin\scripts\reset-admin-password.ps1 -Email admin@admin.com -Password 'your-new-password'
```

Sign in with **email** `admin@admin.com` (not a username). The app uses `admin/.env` → database `eneba` on `127.0.0.1:5432` unless you override `DATABASE_URL` in `.env.local`.

If login fails with **Invalid CSRF token** after config changes, run `php bin/console cache:clear` and restart the PHP built-in server.

## Run the application

```bash
php -S 127.0.0.1:8081 -t public
```

Open [http://127.0.0.1:8081/login](http://127.0.0.1:8081/login)

Set a strong `APP_SECRET` in `.env.local` for non-dev use.

## Tests

Requires PostgreSQL:

```bash
php bin/phpunit
```

Run migrations before tests. PHPUnit loads its own storefront fixtures; production data is never seeded automatically.

## Commerce administration (`ROLE_ADMIN`)

Requires the same **`KEY_ENCRYPTION_SECRET`** as `backend/` (set in `.env.local`). Keys are encrypted on import; admin UI never lists decrypted plaintext.

| Area | Routes |
|------|--------|
| Digital inventory | `/commerce/inventory`, `/commerce/inventory/offer/{id}` (import + stock summary) |
| Orders | `/commerce/orders`, `/commerce/orders/{id}` (read-only; payment + fulfillment status) |
| Buyers | `/commerce/buyers`, `/commerce/buyers/{id}` |
| Catalog | `/catalog/products`, `/catalog/offers`, collections, sellers |

Importing keys updates `inventory_digital_key` and syncs offer `in_stock` / `out_of_stock` from available key count (inactive offers are unchanged). Use **Sync all** on the inventory index to re-run availability for every offer.

CMS saves (navigation, footer, homepage, site settings) bump `storefront_shell_cache.revision` so the backend shell API cache refreshes.

## CMS scope

- Media library (uploads to **Cloudflare R2** via **System → Cloudflare R2**; PHPUnit uses local `var/media/` via `config/services_test.yaml`).
- Header navigation, footer, homepage banners and category nav, website settings, SEO.
- Audit log on create/update/delete.
- RBAC: CMS → `ROLE_CONTENT_MANAGER`, SEO → `ROLE_SEO_MANAGER`, commerce + catalog → `ROLE_ADMIN`, system → `ROLE_SUPER_ADMIN`.