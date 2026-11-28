# PDP product facet field types

**Status:** accepted (2026-11-25)  
**Phase:** 6 Specifications

**Context:** PDP metadata ADR-0124; facet enums ADR-0140, ADR-0141; `ProductCard` ADR-0096.

**Decision — pattern:** **PD-1** — PDP product **`platform`**, **`region`**, and **`genre`** use shared component schemas.

---

## OpenAPI

On the PDP **product** object (ADR-0124):

| Field | Schema |
| --- | --- |
| **`platform`** | **`$ref: Platform`** |
| **`region`** | **`$ref: Region`** |
| **`genre`** | **`$ref: Genre`** |

Allowed values are the **frozen MVP slugs** in [ADR-0141](./0141-mvp-facet-enum-members.md).

## Consistency

- Same facet vocabulary as store **filters** (ADR-0117), **`ProductCard`** (ADR-0096), and homepage shortcuts (ADR-0129).
- **Do not** use unconstrained **string** types for these three fields on PDP.

**Related:** [ADR-0124](./0124-pdp-product-metadata-fields.md), [ADR-0140](./0140-discovery-facet-enums.md).