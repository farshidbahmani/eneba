# Pagination query input validation

**Status:** accepted (2026-11-25)  
**Phase:** 6 Specifications

**Context:** Limit caps ADR-0136; envelope ADR-0097; listing validation ADR-0132; Problem Details ADR-0055, ADR-0122; validation split ADR-0057.

**Decision — pattern:** **PG-3** — strict pagination **input** validation; **200** empty page for valid out-of-range **`offset`**.

*(Distinct from ADR-0116 **PG-3**, which names the **`PaginatedMeta`** / flat envelope **schema** pattern.)*

---

## Scope

All MVP **paginated** list endpoints (e.g. **`GET /api/v1/products`**, **`GET /api/v1/search/products`**, **`GET /api/v1/orders`**).

## `limit`

| Case | Behavior |
| --- | --- |
| **Omitted** | Endpoint-specific **default** (ADR-0136) |
| **Provided** | Integer **≥ 1** and **≤** endpoint **maximum** (ADR-0136) |
| **0**, negative, non-integer, malformed, or **> max** | **HTTP 422** — **`application/problem+json`** |

**Forbidden:** substitute defaults for invalid provided values; **clamp** over-max values.

## `offset`

| Case | Behavior |
| --- | --- |
| **Omitted** | **0** |
| **Provided** | Non-negative **integer** |
| Negative, non-integer, or malformed | **HTTP 422** |

## Valid request, no rows on page

When inputs are **valid** and **`offset` ≥ `total`** (including **`total` = 0**):

- **HTTP 200**
- **`items`:** `[]`
- Echo **exact** **`total`**, the **validated** **`limit`**, and the **validated** **`offset`** (ADR-0097, ADR-0116, ADR-0135 where applicable)

Distinguishes **invalid input** (422) from a **valid** request past the last page.

## Implementation

- Symfony Validator on list **request DTOs** (ADR-0057).
- Align with strict query validation on store listing (ADR-0132).

**Problem `type`:** **`/problems/pagination/invalid-query`** — [ADR-0139](./0139-validation-problem-type-registry.md).

**Related:** [ADR-0136](./0136-pagination-limit-caps.md), [ADR-0097](./0097-pagination-envelope.md), [ADR-0116](./0116-paginated-meta-schema.md).