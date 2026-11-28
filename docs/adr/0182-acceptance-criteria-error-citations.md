# Acceptance criteria: API error citations

**Status:** accepted (2026-11-25)  
**Phase:** 6 Specifications

**Context:** Acceptance doc ADR-0084, ADR-0085; Problem convention ADR-0086; registry ADR-0181; `operationId` ADR-0088.

**Decision — pattern:** **AC-1** — for **HTTP error** acceptance criteria, each **`AC-###`** **MUST** name **`operationId`**, **HTTP status**, and registry **`relativeType`**.

*(Pattern **AC-1** is not an `AC-###` criterion id.)*

---

## Required fields (error / Problem responses)

When a criterion asserts an API **failure** response:

| Field | Rule |
| --- | --- |
| **`operationId`** | From modular OpenAPI ([ADR-0088](./0088-openapi-operation-id-naming.md)) |
| **HTTP status** | Integer (e.g. **422**, **404**, **409**) |
| **`relativeType`** | Path from **`docs/api/v1/problems.yaml`** ([ADR-0181](./0181-problem-type-openapi-registry-file.md)) — **relative**, not deploy-specific absolute URI |

**Example (MUST style):**

> **AC-0XX:** When `discovery_products_list` is called with `sort=invalid`, the API **MUST** respond with **HTTP 422** and Problem **`type`** **`/problems/discovery/invalid-filter`**.

## Rules

- **Do not** rely on OpenAPI alone without an **`AC-###`** for normative assignment coverage (ADR-0084).
- **Success** criteria **MAY** cite **`operationId`** + status **200** without a Problem **`type`**.
- Runtime absolute **`type`** and **`instance`** (ADR-0179, ADR-0180) are **tested in integration**; AC text uses **relative** paths for stability.

**Related:** [ADR-0085](./0085-acceptance-criterion-format.md), [ADR-0086](./0086-problem-details-type-uris.md), [ADR-0181](./0181-problem-type-openapi-registry-file.md).