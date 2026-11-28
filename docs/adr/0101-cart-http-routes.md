# Cart HTTP routes (singleton + lines)

**Status:** accepted (2026-11-25)  
**Phase:** 6 Specifications

**Context:** Guest cart ADR-0005, ADR-0041; cart persistence ADR-0065; qty rules ADR-0004, ADR-0035; merge ADR-0030; URL ADR-0093; no reservation on cart.

**Decision — pattern:** **K1**

---

## Routes

| Method | Path | Role |
| --- | --- | --- |
| **GET** | `/api/v1/cart` | Current session/buyer cart |
| **POST** | `/api/v1/cart/lines` | Add an **offer** line |
| **PATCH** | `/api/v1/cart/lines/{offerId}` | Update line **quantity** |
| **DELETE** | `/api/v1/cart/lines/{offerId}` | Remove line |

**Parameter:** `{offerId}` — **UUID v4** (ADR-0106); at most one line per offer per cart.

---

## Requirements

- **Do not** use **`PUT /api/v1/cart`** to replace the entire cart for ordinary line mutations.
- **Guest** and **authenticated buyer** use the **same HTTP paths**.
- Cart ownership resolved **only** from **server-side session** + authenticated user (ADR-0040, ADR-0041) — **never** accept buyer/cart owner id from client (ADR-0057).
- Preserve qty **1–5**, stock caps, validation, merge rules (ADR-0004, ADR-0030, ADR-0035).
- Cart mutations are **transactional** and **must not reserve inventory** (ADR-0019 reserve on order/commit only).

**Suggested `operationId`s (non-binding):**

- `order_cart_get`
- `order_cart_lines_create`
- `order_cart_line_update` (by `offerId`)
- `order_cart_line_delete` (by `offerId`)

**OPEN:**

- `POST /cart/lines` request body (`offerId`, `quantity`)
- Stale line flags (ADR-0035) in response schema
- CSRF on all mutations (ADR-0043)

**Related:** [ADR-0065](./0065-cart-persistence.md), [ADR-0092](./0092-openapi-operation-resource-nouns.md) (singleton `cart`).