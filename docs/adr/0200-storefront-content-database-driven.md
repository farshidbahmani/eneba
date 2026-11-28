# Storefront content: database-driven layout (Discovery)

**Status:** accepted (2026-11-26)  
**Phase:** 6 Specifications (reopens [ADR-0199](./0199-phase-6-spec-discovery-complete.md) for **layout/content** only — **SF-1**)

**Context:** F-HOME / F-STORE require API-backed UI data ([ADR-0010](./0010-homepage-blocks.md)); configurable storefront content **MUST** live in PostgreSQL and **MUST NOT** be hardcoded in React; **no admin/CMS** in MVP ([PR-001](../requirements/product-requirements.md)); prior homepage aggregate [ADR-0100](./0100-homepage-aggregate-endpoint.md), [ADR-0143](./0143-homepage-response-empty-states.md), [ADR-0142](./0142-homepage-category-shortcut-labels.md) **superseded** for response shape.

---

## Decision — pattern **SF-1**

### Public HTTP (Discovery module)

| `operationId` | Route | Role |
| --- | --- | --- |
| **`discovery_storefront_shell_get`** | **`GET /api/v1/storefront/shell`** | Global chrome: **navigation** tree + **footer** columns |
| **`discovery_homepage_get`** | **`GET /api/v1/homepage`** | Ordered **`sections[]`** (layout + resolved block content) |

**Two endpoints** (no combined round-trip). **No** admin API. **No** CMS UI. Content changes via **idempotent migrations + seed/fixtures** only.

**Data flow:** fixtures/seeds **write** Postgres; Discovery **reads** (ADR-0058). Catalog/product **taxonomy** and PDP/listing **facets** unchanged (Genre / Platform / Region — ADR-0141). Storefront nav “categories” are **configuration**, not a second product taxonomy.

### `GET /api/v1/storefront/shell`

**`StorefrontShellResponse`:** `navigation[]`, `footer[]`.

**`NavigationItem`:** `id`, `label`, `sortOrder`, `linkKind`, `href` (when applicable), `children[]` (same shape, optional).

**`NavigationLinkKind`:**

| Value | Use |
| --- | --- |
| **`spa_route`** | Internal SPA paths (e.g. `/`, `/search`) |
| **`category_menu`** | Grouping nodes; nested **`children`**; optional `href` |
| **`listing_filter`** | Store listing filters (e.g. `/products?genre=action`) |

Server **omits** items with `visible: false` in DB. Tree **MUST NOT** be flattened.

**`FooterColumn`:** `title` (optional), `sortOrder`, `links[]` (`label`, `href`, `sortOrder`). All column titles, labels, links, and ordering from PostgreSQL.

### `GET /api/v1/homepage`

**`HomepageResponse`:** required **`sections[]`** of **`HomepageSection`**.

**`HomepageSection`:** `id`, `type`, `title` (nullable), `sortOrder`, `content` (shape by `type`).

| `type` | `content` | Notes |
| --- | --- | --- |
| **`banner`** | `{ banners: HomepageBannerSlide[] }` | **Multiple** slides; carousel-ready; ordered by `sortOrder` |
| **`product_rail`** | `{ collectionSlug, items: ProductCard[] }` | **Single** section type for Best Sellers, Deals, **Featured**, and other curated rails — distinguished by **`storefront_product_collection.slug`** / DB config, **not** separate API section types |
| **`category_shortcuts`** | `{ items: CategoryShortcut[] }` | Labels + `genre` from DB |

**Visibility & ordering:** return **only** sections with `visible: true`, ordered **`sortOrder` asc**, tie-break **`id` asc**.

**`hideWhenEmpty` (per section, PostgreSQL):**

- **Default `true`** for **`product_rail`**.
- When **`hideWhenEmpty: true`** and resolved `items` (or `banners`) are empty after filtering visible rows → **omit** the section from **`sections`**.
- When **`hideWhenEmpty: false`** and rail is empty → include section with **`content.items: []`** (never `null`).

**Banner section:**

- Slide fields: `id`, `sortOrder`, `imageUrl`, `href` (destination), optional `headline` / `subheadline` / `ctaLabel` (ADR-0130 spirit).
- Only **visible** slides in **`banners`**; ordered by **`sortOrder`**.
- No visible slides → **omit** entire **`banner`**-type section (no `null` placeholder at root).

**Product rails:** collection **slug** identifies behavior (e.g. `best-sellers` max 8 per ADR-0017, `deals` max 12 / `isDeal` per ADR-0168, `featured` per seed curation). Limits enforced server-side from collection config, not separate OpenAPI section types.

### PostgreSQL (storefront config tables — seed-owned)

| Table | Purpose |
| --- | --- |
| `storefront_navigation_item` | Tree: `parent_id`, `label`, `link_kind`, `href`, `sort_order`, `visible` |
| `storefront_footer_column` | `title`, `sort_order` |
| `storefront_footer_link` | `column_id`, `label`, `href`, `sort_order` |
| `storefront_homepage_section` | `type`, `title`, `sort_order`, `visible`, `hide_when_empty`, FK to collection or banner group |
| `storefront_banner_slide` | Per-section slides: image, href, copy, `sort_order`, `visible` |
| `storefront_category_shortcut` | `genre`, `label`, `sort_order`, `visible` |
| `storefront_product_collection` | `slug`, `rule_type` (`sales_rank` \| `deal_curation` \| `manual`) — see [storefront-collection-slugs.md](../requirements/storefront-collection-slugs.md) |
| `storefront_product_collection_item` | `collection_id`, `product_id`, `sort_order` |

Seeds **MUST** be **idempotent** and populate realistic nav, footer, homepage sections, banners, rails, and shortcuts.

### Supersedes

| Prior | Change |
| --- | --- |
| **ADR-0142** HL-3 | DB-driven shortcuts; no frozen five pairs in contract |
| **ADR-0143** HE-3 | **`sections[]`**; per-section empty / omit rules |
| **ADR-0100** (wire shape) | Still one homepage GET; payload is **sections** |
| **OpenAPI** `HomepageResponse` | Fixed four keys removed |
| **AC-030–034** | **Retired** — [ADR-0201](./0201-acceptance-criteria-storefront-layout-batch.md) **AC-059–068** |

**Unchanged:** `ProductCard`, facet enums, store listing/search APIs, checkout/auth.

---

## Acceptance criteria

**AC-059–068** — [ADR-0201](./0201-acceptance-criteria-storefront-layout-batch.md). **SC-124** (2026-11-26).

## Implementation order

1. ~~Spec + OpenAPI~~ (this ADR + **SC-124**).  
2. Migrations + idempotent seeds.  
3. Symfony Discovery handlers + PHPUnit (**AC-059–068**).  
4. Frontend (**AC-068**); **blocked** until backend contract tests exist.

**Related:** [ADR-0058](./0058-discovery-read-access.md), [ADR-0100](./0100-homepage-aggregate-endpoint.md), [ADR-0010](./0010-homepage-blocks.md), [ADR-0202](./0202-openapi-discovery-storefront-pass.md).