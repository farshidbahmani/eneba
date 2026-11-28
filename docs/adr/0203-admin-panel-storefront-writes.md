# Admin Panel: operational storefront writes (shared PostgreSQL)

**Status:** accepted (2026-11-26)  
**Phase:** 6+ (Admin Panel)

**Context:** [ADR-0200](./0200-storefront-content-database-driven.md) and **SC-124** required storefront layout data in PostgreSQL with **no CMS** and changes via **idempotent seeds/migrations** only. [PR-001](../requirements/product-requirements.md) listed **Administrator** as out of scope. Storefront read APIs (`GET /api/v1/storefront/shell`, `GET /api/v1/homepage`) are implemented in `backend/` per ADR-0200. Catalog and storefront entities now live in the shared Composer package `packages/persistence/` (`marketplace/persistence`).

---

## Decision

### Applications

| App | Path | Responsibility |
| --- | --- | --- |
| **Public API** | `backend/` | Serve Discovery JSON APIs; **read** storefront/catalog data for the React storefront |
| **Admin Panel** | `admin/` | Session-authenticated Twig UI; **write** storefront content, future site/SEO/media CMS tables |
| **Storefront UI** | `frontend/` | Unchanged API consumption; **no** visual redesign in admin phases unless a separate AC requires metadata wiring |

Both Symfony apps use the **same PostgreSQL database** (`DATABASE_URL`). They are independent kernels, dependency trees, and deployable units.

### Shared persistence

- **Option A (accepted):** `packages/persistence/` is a path Composer package exposing Doctrine entities for **Catalog** and **Storefront** tables.
- **No duplicated** entity mappings between `backend/` and `admin/`.

### Write vs read boundaries

- **Discovery (backend)** remains **read-only** for `storefront_*` and `catalog_*` at the application layer ([ADR-0058](./0058-discovery-read-access.md) spirit preserved for the public API app).
- **Admin** is the **operational write interface** for storefront configuration (navigation, footer, homepage sections, banners, collections, etc.) once CMS modules ship.
- **No demo seed commands** in production paths ([ADR-0205](./0205-no-automatic-catalog-seeds.md)). PHPUnit uses isolated test fixtures only.

### Public API contracts

- **Unchanged:** `GET /api/v1/storefront/shell`, `GET /api/v1/homepage` wire shapes per ADR-0200 / OpenAPI.
- **New (Phase 2+):** `GET /api/v1/storefront/meta` for database-driven **website identity** and **public SEO defaults** — separate from shell; React loads metadata from the backend API.

### Migration ownership

| Application | Runs migrations? | Migration directory | History table |
| --- | --- | --- | --- |
| **admin** | **Yes** (all DDL) | `admin/migrations/` | `doctrine_migration_versions_admin` |
| **backend** | No | — | — |

**Rules:**

1. All DDL (`catalog_*`, `storefront_*`, `admin_*`, `cms_*`, `setting`, etc.) → **only** `admin/migrations/`.
2. Deploy/bootstrap: `php bin/console doctrine:migrations:migrate` in **`admin/`** on the shared database; populate business data via admin UI.
3. Backend tests invoke admin migrations via `DatabasePreparer`, then `StorefrontTestFixtures` (test env only).

### Security (admin)

- Form login, logout, CSRF, session auth, login rate limiting.
- RBAC: `ROLE_SUPER_ADMIN`, `ROLE_ADMIN`, `ROLE_CONTENT_MANAGER`, `ROLE_SEO_MANAGER` — enforced server-side on every protected route.
- No public registration; first administrator via `app:admin:create-user` console command (no hardcoded credentials).
- Media (Phase 2+): storage abstraction; files **outside** admin `public/`; configurable public base URL; **no SVG** until safe sanitization exists; block delete when referenced.

### Audit (Phase 2+)

Important admin create/update/delete actions on content and settings are recorded in `admin_audit_log` (admin-owned table).

---

## Supersedes / amends

| Prior | Effect |
| --- | --- |
| ADR-0200 “No CMS UI” | **Operational** content editing moves to **admin** ([ADR-0205](./0205-no-automatic-catalog-seeds.md) for data bootstrap) |
| SC-124 “no CMS” | Same as above for ongoing operations |
| PR-001 Administrator **OUT** | **Admin Panel** is in scope for storefront/content operations (not full commerce admin) |

**Unchanged:** Product/checkout/auth APIs, storefront response shapes (except new `/storefront/meta`), React storefront visual design (admin does not restyle the shop).

---

## Implementation order

1. ~~ADR-0203 + `packages/persistence/` + admin scaffold (auth, RBAC, dashboard shell)~~
2. ~~Site settings, SEO, media + `GET /api/v1/storefront/meta` + React metadata wiring~~
3. Navigation, footer, homepage CRUD in admin

**Related:** [ADR-0200](./0200-storefront-content-database-driven.md), [ADR-0058](./0058-discovery-read-access.md), [ADR-0202](./0202-openapi-discovery-storefront-pass.md).