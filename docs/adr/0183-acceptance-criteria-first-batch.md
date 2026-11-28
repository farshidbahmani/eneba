# Acceptance criteria: first `AC-###` batch

**Status:** accepted (2026-11-25)  
**Phase:** 6 Specifications

**Context:** Acceptance doc ADR-0084; authoring order ADR-0090; Discovery routes ADR-0098, ADR-0099, ADR-0100; format ADR-0085.

**Decision — pattern:** **AB-2** — populate **`AC-001`…** with **one happy-path** criterion per **Discovery-related** assignment feature **before** error/validation ACs.

---

## Batch 1 scope (MVP pass 1)

| `AC-###` | `F-*` | `operationId` | Minimum success assert |
| --- | --- | --- | --- |
| **AC-001** | **F-STORE** | `discovery_products_list` | **HTTP 200**; paginated **`ProductCard`** envelope per ADR-0097 |
| **AC-002** | **F-HOME** | `discovery_homepage_get` | **HTTP 200**; homepage aggregate per ADR-0100 |
| **AC-003** | **F-SEARCH** | `discovery_products_search` | **HTTP 200**; valid required **`q`**; paginated **`ProductCard`** items |
| **AC-004** | **F-PRODUCT** | `discovery_product_get` | **HTTP 200**; **`ProductDetailResponse`** for known **`productId`** |

## Rules

- **Success** criteria cite **`operationId`** + **HTTP 200** (no Problem **`type`**).
- **Error** criteria for the same operations follow in **later** batches (**AB-1** not chosen).
- **Batch 2 (F-STORE behavior):** **AC-005–AC-009** — [ADR-0184](./0184-acceptance-criteria-store-behavior-batch.md) (**AE-2**).
- **F-CHECKOUT**, **F-AUTH**, **F-STYLE** happy-path ACs come in **later** batches after their OpenAPI modules.

**Related:** [ADR-0084](./0084-acceptance-criteria-document.md), [ADR-0090](./0090-openapi-authoring-order.md), [ADR-0182](./0182-acceptance-criteria-error-citations.md).