# Public API resource identifiers (UUID v4)

**Status:** accepted (2026-11-25)  
**Phase:** 6 Specifications

**Context:** Path params ADR-0093; shared components ADR-0087; review persistence ADR-0063; cart offer ADR-0106; authorization ADR-0044.

**Decision — pattern:** **U-1** — **UUID v4** for **all** externally addressable resource IDs in the **public API**.

---

## Scope (non-exhaustive)

- **`productId`**
- **`offerId`**
- **`orderId`**
- **`reviewId`**
- Any **future** externally addressable resource IDs in v1

## Rules

- Public API identifiers **MUST** be **UUID v4** strings (RFC 4122 variant 1, version 4).
- Internal DB primary keys **may** remain numeric (or other); **MUST NOT** appear in public paths or response id fields.
- Define reusable **`UuidV4`** in **`_components.yaml`** — **`format: uuid`** + v4 **`pattern`** (ADR-0166); reference in path parameters and response schemas.
- **Validate UUID format** at the API boundary; malformed → **422**; well-formed missing → **404** where applicable — [ADR-0171](./0171-uuid-path-validation-vs-not-found.md) (**PM-1**), ADR-0153.
- **Do not** rely on UUID unpredictability for **authorization** or ownership (ADR-0044, ADR-0106).

**OPEN:**

- Homepage **category shortcut** slugs vs UUIDs (navigation only)
- Seller id exposure on PDP (if any)
- Buyer/user id in responses (if `auth/me` added)

**Related:** [ADR-0087](./0087-openapi-shared-components.md), [ADR-0106](./0106-cart-line-offer-id-uuid.md), [ADR-0166](./0166-uuid-v4-openapi-schema.md).