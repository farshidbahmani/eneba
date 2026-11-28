# Homepage `categoryShortcuts` labels

**Status:** accepted (2026-11-25); **HL-3 frozen-five rule superseded** (2026-11-26) by [ADR-0200](./0200-storefront-content-database-driven.md) (**variable** shortcuts from DB)  
**Phase:** 6 Specifications

**Context:** Shortcuts shape ADR-0129; homepage aggregate ADR-0100; genre enum ADR-0141; catalog seed ADR-0002.

**Decision — pattern:** **HL-3** — backend returns **canonical `genre` slug** plus **human-readable English `label`** from **seed/config** data.

---

## Wire shape

Unchanged: each entry is **`{ genre, label }`** only (ADR-0129) — **no** thumbnails, **no** UUIDs.

## MVP frozen pairs

Returned by **`GET /api/v1/homepage`** in **`categoryShortcuts`**:

| `genre` | `label` |
| --- | --- |
| `action` | `Action` |
| `rpg` | `RPG` |
| `strategy` | `Strategy` |
| `sports` | `Sports` |
| `adventure` | `Adventure` |

## Rules

- **`genre`** MUST be an exact slug from [ADR-0141](./0141-mvp-facet-enum-members.md).
- **`label`** is **backend-owned** (fixtures / config); **do not** hardcode slug→label maps in the **frontend**.
- **English** labels only in MVP; full **i18n** / multilingual label management **out of scope**.
- Changing labels or shortcuts requires updating seed/config, homepage read path, and this ADR when pairs change.
- On homepage, **always** expose **all five** entries in order per [ADR-0143](./0143-homepage-response-empty-states.md).

**Related:** [ADR-0129](./0129-homepage-category-shortcuts.md), [ADR-0100](./0100-homepage-aggregate-endpoint.md), [ADR-0141](./0141-mvp-facet-enum-members.md).