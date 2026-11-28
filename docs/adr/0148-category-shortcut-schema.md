# Shared schema: `CategoryShortcut`

**Status:** accepted (2026-11-25)  
**Phase:** 6 Specifications

**Context:** Homepage shortcuts ADR-0129; genre enum ADR-0140, ADR-0141; labels ADR-0142; shared components ADR-0087.

**Decision — pattern:** **CS-1** — reusable **`CategoryShortcut`** in **`docs/api/v1/_components.yaml`**.

---

## `CategoryShortcut`

| Field | Schema |
| --- | --- |
| **`genre`** | **`$ref: Genre`** |
| **`label`** | **string**, **required**, **minLength: 1** |

No additional properties in MVP (ADR-0129) — **no** **`href`**; SPA builds **`/products?genre={slug}`** (ADR-0149).

## Usage

- Homepage response property **`categoryShortcuts`:** **array** of **`$ref: CategoryShortcut`**.
- Author in **`discovery.yaml`** by reference — **do not** duplicate the object inline.
- Content: five frozen **`{ genre, label }`** pairs — [ADR-0142](./0142-homepage-category-shortcut-labels.md); count and order — [ADR-0143](./0143-homepage-response-empty-states.md).

**Related:** [ADR-0129](./0129-homepage-category-shortcuts.md), [ADR-0100](./0100-homepage-aggregate-endpoint.md), [ADR-0087](./0087-openapi-shared-components.md).