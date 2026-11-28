# Homepage `categoryShortcuts` shape

**Status:** accepted (2026-11-25)  
**Phase:** 6 Specifications

**Context:** Homepage aggregate ADR-0100; store `genre` filter ADR-0117; block 5 ADR-0010.

**Decision — pattern:** **HC-1**

---

## `categoryShortcuts` block

**Type:** **`CategoryShortcut[]`** — [ADR-0148](./0148-category-shortcut-schema.md).

| Field | Rule |
| --- | --- |
| **`genre`** | **`$ref: Genre`** (ADR-0140) |
| **`label`** | Required non-empty **string** — backend seed/config (ADR-0142) |

**No** other fields in MVP contract:

- **No** **`genreId`** / UUID for categories in public API.
- **No** **`thumbnailUrl`** on shortcuts.

## Rules

- **`genre`** values **MUST** match shared **`Genre`** enum (ADR-0140) and store listing filter (ADR-0117).
- **Slugs** preferred over UUIDs for this buyer-facing shortcut (exception to generic UUID-only rule for **non-resource** filter tokens — products/offers/orders still UUID v4 per ADR-0107).
- **No** separate promotion or CMS payload.
- MVP genre/label pairs — [ADR-0142](./0142-homepage-category-shortcut-labels.md); **no** frontend label mapping.
- Homepage **always** returns **all five** shortcuts in fixed order — [ADR-0143](./0143-homepage-response-empty-states.md).

**SPA navigation:** **`/products?genre={slug}`** — [ADR-0149](./0149-category-shortcut-spa-navigation.md); **no** API **`href`**.

**Related:** [ADR-0100](./0100-homepage-aggregate-endpoint.md), [ADR-0140](./0140-discovery-facet-enums.md), [ADR-0142](./0142-homepage-category-shortcut-labels.md), [ADR-0148](./0148-category-shortcut-schema.md).