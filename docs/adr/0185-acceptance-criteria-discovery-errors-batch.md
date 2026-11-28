# Acceptance criteria: Discovery validation errors batch

**Status:** accepted (2026-11-25)  
**Phase:** 6 Specifications

**Context:** Error citation ADR-0182 (**AC-1**); registry ADR-0181 / `problems.yaml`; batches ADR-0183, ADR-0184; validation ADR-0132, ADR-0133, ADR-0134, ADR-0137, ADR-0153, ADR-0172.

**Decision — pattern:** **AE-1** — **`AC-010`…`AC-019`** assert Discovery **Problem** responses using **`operationId`**, HTTP status, and registry **`relativeType`**.

---

## Batch 3 scope

| `AC-###` | `operationId` | Status | `relativeType` |
| --- | --- | ---: | --- |
| **AC-010** | `discovery_products_list` | **422** | `/problems/discovery/invalid-filter` |
| **AC-011** | `discovery_products_list` | **422** | `/problems/discovery/invalid-filter` |
| **AC-012** | `discovery_products_list` | **422** | `/problems/pagination/invalid-query` |
| **AC-013** | `discovery_products_search` | **422** | `/problems/discovery/invalid-query` |
| **AC-014** | `discovery_products_search` | **422** | `/problems/discovery/invalid-query` |
| **AC-015** | `discovery_products_search` | **422** | `/problems/discovery/invalid-query` |
| **AC-016** | `discovery_products_search` | **422** | `/problems/discovery/invalid-query` |
| **AC-017** | `discovery_products_search` | **422** | `/problems/discovery/invalid-filter` |
| **AC-018** | `discovery_product_get` | **422** | `/problems/validation/invalid-uuid` |
| **AC-019** | `discovery_product_get` | **404** | `/problems/not-found` |

## Rules

- Each row is **one** trigger condition (ADR-0085).
- Responses **MUST** use **`application/problem+json`** (ADR-0055).
- **Batch 4 (F-SEARCH success):** [ADR-0186](./0186-acceptance-criteria-search-behavior-batch.md) (**AE-4**).

**Related:** [ADR-0182](./0182-acceptance-criteria-error-citations.md), [ADR-0184](./0184-acceptance-criteria-store-behavior-batch.md), [ADR-0186](./0186-acceptance-criteria-search-behavior-batch.md), [ADR-0139](./0139-validation-problem-type-registry.md).