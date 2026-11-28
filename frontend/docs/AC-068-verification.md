# AC-068 verification — storefront React (no hardcoded business content)

**Date:** 2026-11-26  
**Scope:** Storefront shell + homepage only (ADR-0200)

## API-driven UI

| Surface | Source | Hardcoded in React? |
| --- | --- | --- |
| Primary navigation labels, `href`, `linkKind`, nested children | `GET /api/v1/storefront/shell` → `navigation` | **No** |
| Footer columns, link labels, `href`, ordering | Same shell → `footer` | **No** |
| Homepage section order, types, titles | `GET /api/v1/homepage` → `sections[]` | **No** |
| Banner slides, rails, shortcuts | Per-section `content` from homepage API | **No** |
| Product cards in rails | `content.items` (`ProductCard`) | **No** |

## Allowed non-seed strings (UI chrome only)

| Item | Rationale |
| --- | --- |
| `VITE_APP_NAME` default **Marketplace** (`.env.example`) | Generic app chrome, not catalog/merch copy |
| **Try again**, **Loading**, **Show all**, **Menu**, carousel **Prev/Next** | Generic controls |
| **DeferredRoutePage** message for unimplemented routes | Explains missing commerce areas (not catalog content) |
| **Deal** badge | Derived from API `isDeal` flag (when true) |
| **No products in this collection right now.** | Empty-state copy when API returns `items: []` |

## Static analysis

Repository grep under `frontend/src` for seed literals (`Action`, `best-sellers`, `FAQ`, `Genres` as fixed menu data): **no matches** in source (only types/API identifiers).

Product titles, nav labels, footer links, section titles, and shortcut labels **only appear when returned by the API** (verified in browser a11y snapshot against PostgreSQL seed).

## Manual check

With backend seeded and `npm run dev`:

- Change seed row (e.g. nav label) → header updates after refresh.
- Set `visible: false` on a homepage section → section disappears from UI.
- Empty rail with `hideWhenEmpty: false` → empty-state message, no hardcoded products.

## Out of scope (intentionally not built)

Cart, checkout, auth, PDP, and product listing UIs — routes show **DeferredRoutePage**; links still use API-provided `href` values.

## Screenshots

- Desktop: [`screenshots/homepage-desktop.png`](screenshots/homepage-desktop.png)
- Mobile (emulated 390×844): [`screenshots/homepage-mobile.png`](screenshots/homepage-mobile.png)