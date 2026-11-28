# MVP facet enum members (`Platform`, `Region`, `Genre`)

**Status:** accepted (2026-11-25)  
**Phase:** 6 Specifications

**Context:** Facet enums ADR-0140; catalog product types ADR-0008; listing validation ADR-0132.

**Decision — pattern:** **EM-2** — **curated starter sets**; these are the **complete** allowed MVP values.

Freeze **exact** slugs in **`docs/api/v1/_components.yaml`**:

---

## `Platform`

| Slug |
| --- |
| `pc` |
| `ps5` |
| `xbox-series` |
| `switch` |

## `Region`

| Slug |
| --- |
| `global` |
| `eu` |
| `us` |

## `Genre`

| Slug |
| --- |
| `action` |
| `rpg` |
| `strategy` |
| `sports` |
| `adventure` |

---

## Rules

- Use these slugs **identically** in OpenAPI, **Symfony** validation/domain, and **catalog seed** fixtures (ADR-0140).
- **No** additional members in MVP without updating this ADR, **`_components.yaml`**, backend validation, and seed data in the **same change**.
- Unknown values → **422** (`/problems/discovery/invalid-filter`, ADR-0139).
- **Display labels** (e.g. homepage `categoryShortcuts.label`, UI copy) may be human-readable or localized later; **API wire values** stay these slugs.

## Scope

Covers approved **PC/console game-key** catalog and **five** MVP genre facets (ADR-0008); does **not** expand product-type or catalog breadth.

**Related:** [ADR-0140](./0140-discovery-facet-enums.md), [ADR-0008](./0008-catalog-product-types.md).