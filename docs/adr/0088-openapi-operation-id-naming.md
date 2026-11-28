# OpenAPI `operationId` naming convention

**Status:** accepted (2026-11-25)  
**Phase:** 6 Specifications

**Context:** Modular OpenAPI ADR-0083; bounded contexts ADR-0050; acceptance criteria ADR-0084.

**Decision — pattern:** **O1** — **`{context}_{resource}_{action}`**, **lowercase snake_case**.

---

## Rules

- **Prefix** with owning bounded context:
  - `identity_`
  - `catalog_`
  - `discovery_`
  - `inventory_`
  - `order_`
  - `payment_`
- Form: **`{context}_{resource}_{action}`**
  - **Resource:** stable noun phrase (singular or plural by convention **OPEN**)
  - **Action:** descriptive verb (vocabulary **OPEN**)
- **`operationId` MUST be unique** across **all** OpenAPI v1 modules.
- **Do not** embed HTTP methods or URL path segments in `operationId` — IDs stay stable if routes or verbs change.

**Decision — usage:**

- `operationId` is the **stable reference** for:
  - assignment traceability
  - **AC-###** criteria
  - automated tests
  - generated frontend clients (**generation OPEN**)

**Related:** [ADR-0083](./0083-modular-openapi-contract-first.md), [ADR-0084](./0084-acceptance-criteria-document.md).

**Action verbs:** [ADR-0091](./0091-openapi-operation-action-verbs.md).

**OPEN:**

- Health operations — [ADR-0121](./0121-health-operation-ids.md) (`meta_` prefix)
- Resource noun plurality — [ADR-0092](./0092-openapi-operation-resource-nouns.md) (compound names **OPEN**)
- `inventory_` IDs when no public HTTP surface (reserved vs unused **OPEN**)
- Stripe webhook **outside** v1 — separate id scheme **OPEN**

**Trade-offs:**

| Topic | Implication |
| --- | --- |
| Context prefix | Grep by module; aligns with yaml file ownership |
| No HTTP in id | Refactors route without breaking test/client refs |
| Global uniqueness | Requires light registry discipline when adding ops |