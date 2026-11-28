# Category shortcut SPA navigation

**Status:** accepted (2026-11-25)  
**Phase:** 6 Specifications

**Context:** `CategoryShortcut` ADR-0148; store listing ADR-0098, ADR-0117; multi-value filters ADR-0131; URL conventions ADR-0093.

**Decision — pattern:** **HN-1** — frontend-built URLs; **no** `href` on the API.

---

## URL pattern

When the buyer activates a category shortcut, the SPA navigates to:

**`/products?genre={slug}`**

| Part | Rule |
| --- | --- |
| **Path** | **`/products`** — existing store listing route (not **`/store`**) |
| **`{slug}`** | Canonical **`genre`** from **`CategoryShortcut.genre`** (ADR-0141) |

**Example:** `genre: action` → **`/products?genre=action`**

## Query encoding

- Single shortcut → **one** **`genre`** query parameter (ADR-0131 / **MV-1**).
- Listing API remains **`GET /api/v1/products`** with the same **`genre`** filter semantics.

## API contract

- **`CategoryShortcut`** exposes only **`genre`** and **`label`** — **no** **`href`** (ADR-0148).
- Navigation URL construction is **frontend** responsibility.

## Default UX

- Default shortcut action opens the **selected genre listing** (typically **only** that **`genre`** filter unless product UX explicitly preserves other active filters).

**Related:** [ADR-0129](./0129-homepage-category-shortcuts.md), [ADR-0148](./0148-category-shortcut-schema.md), [ADR-0098](./0098-store-products-list-route.md).