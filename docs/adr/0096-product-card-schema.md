# Shared OpenAPI schema: `ProductCard`

**Status:** accepted (2026-11-25)  
**Phase:** 6 Specifications

**Context:** Shared components ADR-0087; store listing price ADR-0011; deals ADR-0014; EUR ADR-0009; R2 images ADR-0074.

**Decision — pattern:** **PC2** — minimum fields for **standard** and **deal** product cards.

**Location:** `ProductCard` schema in **`docs/api/v1/_components.yaml`** (ADR-0087).

---

## Required fields

| Field | Type / rule |
| --- | --- |
| **`productId`** | **`$ref: UuidV4`** (ADR-0152, ADR-0107) |
| **`title`** | Display title |
| **`thumbnailUrl`** | Absolute HTTPS URL (ADR-0074) |
| **`listingPriceCents`** | Integer **EUR cents** per ADR-0011 (min eligible offer) |
| **`platform`** | **`$ref: Platform`** (ADR-0140) |
| **`region`** | **`$ref: Region`** (ADR-0140) |
| **`isDeal`** | Required **`boolean`** — always **`true`** or **`false`** (ADR-0175 **ID-1**) |

## Optional fields

| Field | Rule |
| --- | --- |
| **`referencePriceCents`** | Optional integer EUR cents — seed only — [ADR-0167](./0167-product-card-reference-pricing.md) |

**Discount %:** **not** in API (**DC-1**, ADR-0167); frontend may derive for display only.

## Excluded from shared `ProductCard` (MVP)

- **`genre`** / genre labels
- **`sellerCount`**
- **`offerCount`**

Richer product data and seller offers belong in **Discovery PDP** (and related) responses, not the shared card shape.

**Money:** `*Cents` EUR only; no `currency` field — [ADR-0114](./0114-money-eur-cents-without-currency-field.md).

**OPEN:**

- Additional card-only flags (e.g. out-of-stock badge) without offer counts

**Related:** [ADR-0087](./0087-openapi-shared-components.md), [ADR-0011](./0011-store-filters-and-sorting.md), [ADR-0152](./0152-product-card-product-id-uuid.md), [ADR-0167](./0167-product-card-reference-pricing.md), [ADR-0175](./0175-product-card-is-deal-required.md).