# PostgreSQL verification report (Discovery storefront)

**Date:** 2026-11-26  
**Migration:** `DoctrineMigrations\Version20261126193220` (native `UUID` columns)  
**Database:** `eneba_marketplace` on `127.0.0.1:5433` (local verification cluster; see `scripts/verify-postgresql.ps1`)

## Commands executed

| Step | Result |
| --- | --- |
| `doctrine:migrations:migrate` | **OK** (27 SQL statements) |
| `StorefrontTestFixtures` × 2 (via PHPUnit) | **OK** — idempotent fixture apply (no console seed command) |
| `php bin/phpunit -c phpunit.postgresql.xml.dist` | **OK** — 2 tests, 33 assertions |
| `php bin/phpunit tests/Discovery/StorefrontDiscoveryTest.php` | **OK** — 7 tests, 66 assertions (SQLite / `schema:create`) |

## AC-059–067 coverage (PostgreSQL suite)

| AC | PostgreSQL verification |
| --- | --- |
| **059–061** | Shell 200; navigation + footer; nested `children` + `linkKind`; footer `sortOrder` / link ordering |
| **062–063** | Homepage `sections` sorted; hidden section title *Hidden when empty* absent |
| **064** | Rails for `best-sellers` (≤8), `deals` (≤12, `isDeal`), `featured` (≥1) |
| **065** | `category_shortcuts` items from DB |
| **066** | Banner section with ≥2 slides, ordered `sortOrder` |
| **067** | *Empty rail visible* with `hideWhenEmpty: false` → `items: []`; hidden rails omitted |
| *(extra)* | `testFixturesIdempotencyOnPostgres` — stable row counts + stable homepage JSON hash after second fixture apply |
| *(extra)* | `OpenApiResponseValidator` — structural check vs `docs/api/dist/openapi.bundled.yaml` |

## Idempotency (PostgreSQL)

Second `StorefrontTestFixtures::applyIdempotentBaseline` run:

- **No row-count drift** across `catalog_*` and `storefront_*` tables (asserted in PHPUnit).
- **Homepage response SHA-256 unchanged** after second fixture apply.

**Row counts after double apply** (representative):

| Table | Rows |
| --- | ---: |
| `catalog_product` | 10 |
| `catalog_offer` | 10 |
| `storefront_navigation_item` | 5 |
| `storefront_footer_column` / `storefront_footer_link` | 1 / 2 |
| `storefront_homepage_section` | 7 (includes hidden + empty-rail fixtures) |
| `storefront_banner_slide` | 2 |
| `storefront_category_shortcut` | 3 |
| `storefront_product_collection` | 4 (incl. `empty-rail-fixture`) |
| `storefront_product_collection_item` | 8 |

## SQLite vs PostgreSQL

| Topic | SQLite (tests) | PostgreSQL (primary) |
| --- | --- | --- |
| Schema apply | `doctrine:schema:create` from entities | `doctrine:migrations:migrate` |
| UUID storage | ORM maps to platform type | Native `UUID` columns in migration |
| Discovery HTTP JSON | Same PHP providers | Same — **no intentional wire difference** |
| Migrations file | **Not used** on SQLite (PG-specific SQL) |

Optional parity script: `php scripts/compare-platform-payloads.php` (requires fresh DB per run).

## Known limitations

1. **Day-to-day dev** uses PostgreSQL on **5432** (`postgres` user; password in `.env.local`). Optional **dedicated cluster on 5433** (`var/pg-verify`, trust) remains for `scripts/verify-postgresql.ps1` / `phpunit.postgresql.xml.dist`.
2. **Production / Compose** should use `DATABASE_URL` pointing at the real `app` database once credentials match `compose.yaml`.
3. PHPUnit PostgreSQL run reports **1 deprecation** on PHP 8.5 (Symfony 7.2 dependency noise); assertions still pass.
4. OpenAPI check is **structural** (required fields, enums, UuidV4 pattern, section `content` shapes) — not full JSON Schema draft validation.
5. Catalog seed is **10 demo products** only (storefront slice), not full ADR-0016 volume.
6. **AC-068** (React no hardcoded content) **not** exercised — frontend still blocked.

## Frontend

**Blocked** pending your approval of this verification pass.