# OpenAPI authoring order (pass 1)

**Status:** accepted (2026-11-25)  
**Phase:** 6 Specifications

**Context:** Modular OpenAPI ADR-0083; shared components ADR-0087; Inventory internal-only ADR-0083/0050.

**Decision — pattern:** **W3** — fully specify in this order:

1. **`docs/api/v1/_components.yaml`** — shared schemas first (`MoneyCents`, `Pagination`, `ProductCard`, `Problem`, plus other cross-module types as needed).
2. **`docs/api/v1/problems.yaml`** — Problem **`type`** registry ([ADR-0181](./0181-problem-type-openapi-registry-file.md)).
3. **`docs/api/v1/discovery.yaml`** — public read API (store, homepage blocks, search, PDP).
4. Then continue with **Identity**, then **Order** (cart + checkout) and **Payment**, respecting dependencies and assignment demo flow **F-AUTH** → browse → **F-CHECKOUT**.

**Rationale:**

- Reusable schemas before context modules `$ref` them.
- Discovery covers **F-STORE**, **F-HOME**, **F-SEARCH**, **F-PRODUCT** early.
- Authoritative **product / offer / listing-price** shapes before cart and checkout contracts.
- Less duplication and rework in later modules.

**Decision — `inventory.yaml` pass 1 (stub):** **YES**

- Include **`docs/api/v1/inventory.yaml`** with an explicit statement: **no public HTTP operations** in the MVP.
- Inventory capabilities are via **internal Application-level** contracts from other contexts (especially **Order**).
- **Do not** invent public Inventory endpoints to populate the module.

**Acceptance batches:** ADR-0183–0191 (**AC-001–039**). **OpenAPI passes 1–5** — [ADR-0189](./0189-openapi-pass1-discovery-authoring.md) through [ADR-0196](./0196-openapi-pass5-meta-health-authoring.md). **catalog** / **inventory** remain intentional stubs (no public HTTP).

**OPEN:**

- Exact sequence after Identity (Payment before/after Order partial spec)
- When **`catalog.yaml`** is fully specified vs Discovery-only read DTOs

**Related:** [ADR-0083](./0083-modular-openapi-contract-first.md), [ADR-0050](./0050-bounded-contexts.md).