# Homepage `bestSellers` item shape

**Status:** accepted (2026-11-25)  
**Phase:** 6 Specifications

**Context:** Homepage aggregate ADR-0100; ProductCard ADR-0096; best sellers ADR-0017.

**Decision — pattern:** **HB-1**

---

## `bestSellers` block

- **Type:** array of **`ProductCard`** (`$ref` from `_components.yaml`).
- **Same schema** as store listing and global search — **no** homepage-specific reduced shape.

## Rules

- **Do not** expose **`salesCount`**, rank, or other **internal ranking metadata** in the public API.
- Ranking and ordering are **server-side** only (ADR-0017: top 8 by seeded `salesCount`, tie-break product id).
- Deterministic ranking rules **unchanged**.

**Related:** [ADR-0100](./0100-homepage-aggregate-endpoint.md), [ADR-0017](./0017-best-sellers-homepage-block.md).