# HTTP 404 Problem `type`

**Status:** accepted (2026-11-25)  
**Phase:** 6 Specifications

**Context:** Problem convention ADR-0086; authorization ADR-0044; UUID rules ADR-0171; validation registry ADR-0139.

**Decision — pattern:** **NF-1** — **one** canonical relative **`type`** for **404 Not Found**.

---

## Registry

| Relative `type` | HTTP | Use when |
| --- | ---: | --- |
| **`/problems/not-found`** | **404** | Well-formed request but the targeted **resource is missing** or **not visible** to the caller (including buyer cross-owner cases per ADR-0044) |

## Rules

- Use the **same** `type` across modules (Discovery, Order, Identity, …).
- **Do not** use **403** for cross-owner missing resources when ADR-0044 applies → **404** + **`/problems/not-found`**.
- **Do not** use **404** for **malformed** UUIDs → **422** **`/problems/validation/invalid-uuid`** (ADR-0171).
- OpenAPI: document on operations that return **404**; absolute URI at runtime (ADR-0086).

**Related:** [ADR-0139](./0139-validation-problem-type-registry.md), [ADR-0044](./0044-order-authorization.md), [ADR-0171](./0171-uuid-path-validation-vs-not-found.md).