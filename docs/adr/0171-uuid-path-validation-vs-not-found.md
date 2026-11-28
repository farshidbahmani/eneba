# UUID path parameters: validation vs not found

**Status:** accepted (2026-11-25)  
**Phase:** 6 Specifications

**Context:** `UuidV4` ADR-0166; malformed UUID ADR-0153; PDP ADR-0170; order authorization ADR-0044.

**Decision — pattern:** **PM-1** — **distinguish** syntactic invalidity from missing resources.

---

## Malformed id

When a path (or validated query) parameter must be **UUID v4** but fails syntax:

- **HTTP 422**
- **`type`:** **`/problems/validation/invalid-uuid`** (ADR-0153)

Applies e.g. to **`GET /api/v1/products/{productId}`**, **`GET /api/v1/orders/{orderId}`**, etc.

## Well-formed id, resource missing

When the id is **valid UUID v4** but the resource does not exist (or is **not visible** to the caller):

- **HTTP 404** with RFC 9457 **Problem**; **`type`:** **`/problems/not-found`** (ADR-0172)
- Buyer-scoped resources: cross-owner → **404** (ADR-0044), **not** 403

## Examples

| Request | Result |
| --- | --- |
| `GET /products/not-a-uuid` | **422** |
| `GET /products/{valid-unknown}` | **404** (ADR-0170) |
| `GET /orders/{valid-unknown}` (authenticated buyer) | **404** |

**Related:** [ADR-0153](./0153-malformed-uuid-problem-type.md), [ADR-0166](./0166-uuid-v4-openapi-schema.md), [ADR-0170](./0170-pdp-without-purchasable-offers.md), [ADR-0044](./0044-order-authorization.md).