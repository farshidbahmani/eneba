# Shared OpenAPI `Problem` schema (RFC 9457)

**Status:** accepted (2026-11-25)  
**Phase:** 6 Specifications

**Context:** Problem Details ADR-0055; relative `type` in contract / absolute at runtime ADR-0086; shared components ADR-0087.

**Decision — pattern:** **Pr-1**

**Location:** **`Problem`** in **`docs/api/v1/_components.yaml`**.

---

## Required properties

| Property | Type | Role |
| --- | --- | --- |
| **`type`** | `string` | Problem type URI (contract examples use **relative** paths per ADR-0086; **runtime** responses use **absolute** HTTPS URIs) |
| **`title`** | `string` | Short human-readable summary |
| **`status`** | `integer` | HTTP status code |
| **`detail`** | `string` | Explanation for this occurrence |

## Optional properties (base schema)

| Property | Type |
| --- | --- |
| **`instance`** | `string` — URI for this occurrence (runtime: failing request URL — ADR-0180) |

## Rules

- Error responses use **`application/problem+json`** (ADR-0055).
- **Extension** properties (**`errors`**, **`checkoutConflicts`**, etc.) are **not** in the shared base schema until separately specified.
- Extensions appear only in **operation-specific** response schemas where needed.
- **Do not** require empty extension arrays/objects on responses that do not use them.
- **All** API error responses MUST conform to this shared **Problem** contract (plus documented extensions where applicable).

**`errors` extension:** **`ValidationError[]`** — [ADR-0163](./0163-validation-error-schema.md).

**`checkoutConflicts` extension:** **`CheckoutConflict[]`** — [ADR-0164](./0164-checkout-conflicts-schema.md).

**Related:** [ADR-0163](./0163-validation-error-schema.md), [ADR-0164](./0164-checkout-conflicts-schema.md), [ADR-0180](./0180-problem-instance-uri.md), [ADR-0086](./0086-problem-details-type-uris.md), [ADR-0087](./0087-openapi-shared-components.md).