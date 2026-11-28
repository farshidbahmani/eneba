# Shared `UuidV4` OpenAPI schema

**Status:** accepted (2026-11-25)  
**Phase:** 6 Specifications

**Context:** Public ids ADR-0107; malformed UUID Problem ADR-0153; shared components ADR-0087.

**Decision — pattern:** **UV-5** — **`UuidV4`** with **`format: uuid`** and normative **`pattern`**.

---

## `UuidV4` (`_components.yaml`)

| Keyword | Value |
| --- | --- |
| **`type`** | `string` |
| **`format`** | `uuid` |
| **`pattern`** | `^[0-9a-f]{8}-[0-9a-f]{4}-4[0-9a-f]{3}-[89ab][0-9a-f]{3}-[0-9a-f]{12}$` |

## Semantics

- **RFC 4122** version **4**, variant **1** (ADR-0107).
- Pattern enforces lowercase hex and version/variant nibbles.
- Symfony validation **MUST** apply the same rule; malformed values → **422** **`/problems/validation/invalid-uuid`** (ADR-0153).

## Usage

Reference via **`$ref: UuidV4`** on path parameters and id fields (`productId`, `offerId`, `orderId`, `reviewId`, etc.) — do not duplicate pattern inline.

**Related:** [ADR-0107](./0107-public-api-uuid-v4-ids.md), [ADR-0153](./0153-malformed-uuid-problem-type.md), [ADR-0087](./0087-openapi-shared-components.md).