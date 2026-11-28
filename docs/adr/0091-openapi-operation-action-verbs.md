# OpenAPI `operationId` action verbs

**Status:** accepted (2026-11-25)  
**Phase:** 6 Specifications

**Context:** `operationId` pattern ADR-0088; checkout domain ADR-0024; search ADR-0012.

**Decision — vocabulary:** **V1** — semantic **action** verbs.

---

## Standard verbs

| Intent | Action verb |
| --- | --- |
| Read **single** resource | **`get`** |
| Read **collection** | **`list`** |
| **Create** resource | **`create`** |
| **Modify** existing resource | **`update`** |
| **Remove** resource | **`delete`** |

## Domain-specific verbs

Use explicit **business** verbs where requirements/ADRs define distinct actions, e.g.:

- **`search`** (global/product search — ADR-0012)
- **`review`**, **`commit`** (checkout flow — ADR-0024)
- Additional domain verbs added only with **ADR/requirement** backing — **OPEN** registry

---

## Rules

- Apply consistently across **all six** bounded contexts (public operations only where they exist).
- **Do not** use HTTP method names (`post`, `patch`, `put`, …) as **operation actions**.
- Prefer **domain meaning** over transport details.
- **`operationId` stability** when HTTP method or route changes (ADR-0088).

**Resource nouns:** [ADR-0092](./0092-openapi-operation-resource-nouns.md).

**Related:** [ADR-0088](./0088-openapi-operation-id-naming.md).

**Examples (non-normative):**

- `discovery_store_listProducts`
- `discovery_product_getProduct`
- `order_checkout_createReview`