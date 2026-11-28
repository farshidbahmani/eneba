# Acceptance criteria: centralized document

**Status:** accepted (2026-11-25)  
**Phase:** 6 Specifications

**Context:** Assignment traceability [`official-assignment-summary.md`](../requirements/official-assignment-summary.md); modular OpenAPI ADR-0083.

**Decision — pattern:** **A1** — one centralized acceptance criteria document.

**Artifact:**

- **`docs/requirements/acceptance-criteria.md`**

**Decision — organization:**

- Sections grouped by **official assignment feature IDs** (`F-STORE`, `F-HOME`, `F-SEARCH`, `F-PRODUCT`, `F-CHECKOUT`, `F-AUTH`, `F-STYLE`, and other applicable features).

**Decision — criterion IDs:**

- Each acceptance criterion has a **unique, stable ID**: **`AC-001`**, **`AC-002`**, …
- IDs **persist** when criteria are edited or reordered.
- **Never reuse** a retired ID.

**Decision — quality bar:**

- Criteria MUST be **objectively testable** and **unambiguous**.

**Decision — traceability:**

- Each criterion MUST link where applicable to:
  - product requirements (**PR-***)
  - architecture requirements (**AR-***)
  - **ADRs**
  - future OpenAPI **`operationId`s**

**Decision — verification mapping (future):**

- Criteria MUST be mappable to **PHPUnit** (unit/integration) and **frontend E2E** tests (tooling **OPEN**).

**Decision — relationship to assignment summary:**

- [`official-assignment-summary.md`](../requirements/official-assignment-summary.md) remains the **assignment traceability summary**.
- It **references** `acceptance-criteria.md` rather than **duplicating** all criteria.

**OPEN:**

- **Playwright** (or other) E2E tag ↔ `AC-###` mapping
- Whether deliverable / technical IDs (`D-*`, `T-*`) get AC sections

**Batches:** [ADR-0183](./0183-acceptance-criteria-first-batch.md) (**AC-001–004**); [ADR-0184](./0184-acceptance-criteria-store-behavior-batch.md) (**AC-005–009**); [ADR-0185](./0185-acceptance-criteria-discovery-errors-batch.md) (**AC-010–019**); [ADR-0186](./0186-acceptance-criteria-search-behavior-batch.md) (**AC-020–024**); [ADR-0187](./0187-acceptance-criteria-pdp-behavior-batch.md) (**AC-025–029**); [ADR-0188](./0188-acceptance-criteria-homepage-behavior-batch.md) (**AC-030–034**); next id **AC-035**.

**Related:** [ADR-0083](./0083-modular-openapi-contract-first.md), [ADR-0085](./0085-acceptance-criterion-format.md), [ADR-0182](./0182-acceptance-criteria-error-citations.md), [ADR-0183](./0183-acceptance-criteria-first-batch.md), [ADR-0184](./0184-acceptance-criteria-store-behavior-batch.md), [ADR-0185](./0185-acceptance-criteria-discovery-errors-batch.md), [ADR-0186](./0186-acceptance-criteria-search-behavior-batch.md), [ADR-0187](./0187-acceptance-criteria-pdp-behavior-batch.md), [ADR-0188](./0188-acceptance-criteria-homepage-behavior-batch.md).