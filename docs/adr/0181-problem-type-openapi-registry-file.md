# OpenAPI Problem `type` registry file

**Status:** accepted (2026-11-25)  
**Phase:** 6 Specifications

**Context:** Relative `type` convention ADR-0086; partial ADR table ADR-0139; shared `Problem` ADR-0122; modular OpenAPI ADR-0083.

**Decision — pattern:** **PR-4** — **central normative registry** in **`docs/api/v1/problems.yaml`**; context modules **reference** entries (no ad-hoc-only `type` strings).

---

## Artifact

**`docs/api/v1/problems.yaml`** — authoritative **contract** list of MVP Problem **`type`** relative paths.

Each registry entry includes at minimum:

| Field | Role |
| --- | --- |
| **`relativeType`** | Stable path (ADR-0086 **P3**), e.g. `/problems/discovery/invalid-query` |
| **`status`** | Typical HTTP status (integer) |
| **`title`** | Short normative summary for OpenAPI docs |
| **`sourceAdr`** | Link / id for behavioral detail (e.g. ADR-0139 slice) |

Additional **`type`** values added when ADRs land (cart, identity, CSRF, …) — update **`problems.yaml`** in the **same PR** as the ADR.

## Usage in context modules

- Error **responses** **`$ref`** the matching registry entry (or a thin wrapper response component that **`$ref`s** it) for **`type`** / **`status`** / **`title`** consistency.
- **Examples** on operations **MAY** embed a full **`Problem`** example; **`type`** in examples **MUST** match the registry **`relativeType`**.
- **Do not** introduce a new relative path in a module YAML without a registry row (**PR-3** rejected).

## Relationship to ADRs

- **ADR-0139** and module-specific ADRs remain **behavioral** source of truth (when each type applies).
- **`problems.yaml`** is the **contract index** Spectral/reviewers use to detect drift.

## Authoring order (pass 1)

After **`_components.yaml`** defines shared **`Problem`** ([ADR-0090](./0090-openapi-authoring-order.md)), seed **`problems.yaml`** with known types, then author context modules.

**Bundling:** Redocly merges module **`$ref`s** — [ADR-0190](./0190-openapi-redocly-bundle-ci.md). Registry file is documentary unless referenced from operations.

**Related:** [ADR-0086](./0086-problem-details-type-uris.md), [ADR-0139](./0139-validation-problem-type-registry.md), [ADR-0087](./0087-openapi-shared-components.md).