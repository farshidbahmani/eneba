# No automatic catalog or storefront seeds

**Status:** accepted (2026-11-28)  
**Supersedes:** operational use of [ADR-0002](./0002-catalog-via-seed-data.md), bootstrap sections of [ADR-0016](./0016-seed-volume-and-demo-fixtures.md)

**Context:** Catalog, sellers, offers, inventory, and storefront layout are managed in production through the **admin panel**. Demo console seeders (`app:seed-storefront`, `app:settings:seed`) risk overwriting operator data and are unnecessary once admin CRUD exists.

## Decision

1. **No** Symfony console commands in `backend/` or `admin/` that insert sample products, offers, digital keys, or storefront configuration for dev/prod.
2. **No** automatic seed execution in setup scripts, Docker entrypoints, deploy hooks, or application boot.
3. **`admin/migrations/`** may insert **schema-related defaults only** (empty setting JSON shells, singleton cache row, CMS site metadata placeholders). Operators replace placeholders via admin UI.
4. **PHPUnit** may use `backend/tests/Support/StorefrontTestFixtures` and `CommerceTestInventory` against the test database only (`DatabasePreparer` never targets production).

## Consequences

| Area | Before | After |
| --- | --- | --- |
| Fresh dev DB | migrate + `app:seed-storefront` | migrate + admin CRUD for catalog/storefront |
| Backend tests | `DatabasePreparer` → seed command | `DatabasePreparer` → `StorefrontTestFixtures` |
| Settings bootstrap | `app:settings:seed` | migration `setting` rows + admin UI |

Historical ADRs that mention seeds remain for traceability; treat this ADR as the operational source of truth.