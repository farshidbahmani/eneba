# OpenAPI `operationId` resource noun convention

**Status:** accepted (2026-11-25)  
**Phase:** 6 Specifications

**Context:** `operationId` pattern ADR-0088; action verbs ADR-0091.

**Decision — pattern:** **R1** — plural for collections; singular for single/singleton resources.

---

## Rules

- **Collection** operations (`list`, paginated `search` results, etc.): **plural** resource segment  
  - Example: `discovery_products_list`
- **Single-resource** operations (`get`, `update`, `delete` on one id): **singular** resource segment  
  - Example: `discovery_product_get`
- **Singleton** resources (one per actor/session): **singular** resource segment  
  - Examples: `order_cart_get`, `identity_session_delete`
- **Do not** derive resource names mechanically from **URL paths** — `operationId` remains **independent** of route naming (ADR-0088).

**Checkout compound names:** [ADR-0119](./0119-checkout-operation-ids.md).

**Related:** [ADR-0088](./0088-openapi-operation-id-naming.md), [ADR-0091](./0091-openapi-operation-action-verbs.md).