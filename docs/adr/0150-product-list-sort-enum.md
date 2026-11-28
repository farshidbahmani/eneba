# Shared schema: `ProductListSort`

**Status:** accepted (2026-11-25)  
**Phase:** 6 Specifications

**Context:** Store listing params ADR-0117; filters ADR-0011; validation ADR-0132; problem types ADR-0139; shared components ADR-0087.

**Decision — pattern:** **SO-1** — reusable **`ProductListSort`** in **`docs/api/v1/_components.yaml`**.

---

## Enum members (MVP)

| Value | Semantics |
| --- | --- |
| **`price_asc`** | Listing price ascending (ADR-0011 S1) |
| **`price_desc`** | Listing price descending (ADR-0011 S1) |
| **`name_asc`** | Product title A→Z (ADR-0011 S2) |

**Forbidden in MVP:** **`best_sellers`**, popularity, or any value outside the three above (ADR-0011 S3 **OUT**).

## Usage

- **`GET /api/v1/products`** and **`GET /api/v1/search/products`** query parameter **`sort`:** **`$ref: ProductListSort`** in **`discovery.yaml`** (search default when omitted — ADR-0178, not ADR-0151).
- **Symfony** enforces the **same** allowed set; unknown or empty explicit **`sort`** → **HTTP 422** with **`/problems/discovery/invalid-filter`** (ADR-0132, ADR-0139).
- **Default** when omitted: **`name_asc`** — [ADR-0151](./0151-store-listing-sort-default-and-stability.md).

**Related:** [ADR-0117](./0117-store-listing-query-parameters.md), [ADR-0087](./0087-openapi-shared-components.md), [ADR-0151](./0151-store-listing-sort-default-and-stability.md).