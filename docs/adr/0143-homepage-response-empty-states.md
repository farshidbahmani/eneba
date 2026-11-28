# Homepage aggregate empty states and required keys

**Status:** accepted (2026-11-25); **HE-3 fixed top-level keys superseded** (2026-11-26) by [ADR-0200](./0200-storefront-content-database-driven.md) (`sections[]` + per-section empty rules)  
**Phase:** 6 Specifications

**Context:** Homepage aggregate ADR-0100; banner ADR-0130; blocks ADR-0127–0129; shortcuts ADR-0142.

**Decision — pattern:** **HE-3** — **stable** top-level shape; **empty collections as `[]`**; **fixed** category shortcuts.

**Route:** **`GET /api/v1/homepage`**

---

## Required top-level properties

All four keys **MUST** be present on every **200** response:

| Key | Type when empty / absent content |
| --- | --- |
| **`banner`** | Object when active banner exists; otherwise **`null`** (ADR-0130) |
| **`bestSellers`** | **`ProductCard[]`** — **`[]`** when none |
| **`deals`** | **`ProductCard[]`** — **`[]`** when none |
| **`categoryShortcuts`** | **`{ genre, label }[]`** — **always five** entries (never **`[]`**, never **`null`**) |

**Forbidden:**

- **`null`** for **`bestSellers`**, **`deals`**, or **`categoryShortcuts`**
- **Omitting** any of the four keys

## Product blocks

- **`bestSellers`** and **`deals`** are always **arrays** (ADR-0127, ADR-0128).
- Empty catalog / no qualifying deals → **`[]`**; other blocks still return per ADR-0100.

## `categoryShortcuts`

- **Always** return all five MVP pairs from [ADR-0142](./0142-homepage-category-shortcut-labels.md).
- **Backend-provided** (seed/config); **not** hardcoded in the frontend.
- **Deterministic order** — same sequence as [ADR-0142](./0142-homepage-category-shortcut-labels.md):  
  `action`, `rpg`, `strategy`, `sports`, `adventure`

## Stability

Response shape is **independent** of transient catalog availability (except **`banner`** object vs **`null`**).

**Related:** [ADR-0100](./0100-homepage-aggregate-endpoint.md), [ADR-0142](./0142-homepage-category-shortcut-labels.md).