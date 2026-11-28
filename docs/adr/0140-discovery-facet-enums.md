# Discovery facet enums (`Platform`, `Region`, `Genre`)

**Status:** accepted (2026-11-25)  
**Phase:** 6 Specifications

**Context:** Shared components ADR-0087; store filters ADR-0011, ADR-0117; `ProductCard` ADR-0096; homepage shortcuts ADR-0129; catalog seed ADR-0002; listing validation ADR-0132.

**Decision — pattern:** **FE-2** — canonical **string enums** in **`docs/api/v1/_components.yaml`**.

---

## Shared schemas

Define reusable component schemas (names **`Platform`**, **`Region`**, **`Genre`**):

- **`type: string`** with explicit **`enum`** member lists.
- Slugs **lowercase**, **stable**, **URL-friendly** (kebab-case where multi-word).

## References

**MUST** `$ref` these schemas from:

- **`GET /api/v1/products`** query parameters **`platform`**, **`region`**, **`genre`** (arrays per ADR-0131).
- **`ProductCard`** fields **`platform`**, **`region`** (ADR-0096).
- **`CategoryShortcut`** / homepage **`categoryShortcuts`** (ADR-0148, ADR-0129).
- PDP product **`platform`**, **`region`**, **`genre`** (ADR-0145).
- Other Discovery response fields that expose the same facets when added.

**Do not** duplicate inline enum lists across modules.

## Runtime validation

- **OpenAPI** documents allowed values for clients and contract tests.
- **Symfony** enforces the **same** allowed sets server-side (DTO / domain constraints). **OpenAPI alone is insufficient.**
- Unknown facet values → **422** with **`/problems/discovery/invalid-filter`** (ADR-0132, ADR-0139).

## Seed data

- Catalog **fixtures** (ADR-0002) **MUST** use **only** values from these enums.
- **No** generated manifest or build-time codegen for enum sync in MVP.

## Change control

Adding a **platform**, **region**, or **genre** requires **one coordinated change**:

1. Update **`_components.yaml`** enum members.
2. Update Symfony validation / domain allowed values.
3. Update seed fixtures (and tests/examples as needed).

## Source of truth

- **Contract:** OpenAPI shared enum schemas (FE-2).
- **Authority at runtime:** Symfony validation aligned with that contract.

**MVP enum members:** frozen slugs — [ADR-0141](./0141-mvp-facet-enum-members.md).

**Related:** [ADR-0087](./0087-openapi-shared-components.md), [ADR-0117](./0117-store-listing-query-parameters.md), [ADR-0096](./0096-product-card-schema.md), [ADR-0141](./0141-mvp-facet-enum-members.md).