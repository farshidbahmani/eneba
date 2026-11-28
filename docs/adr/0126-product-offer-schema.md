# Shared schema: `ProductOffer`

**Status:** accepted (2026-11-25)  
**Phase:** 6 Specifications

**Context:** PDP offers ADR-0123, ADR-0125; MoneyCents ADR-0115; UuidV4 ADR-0107; shared components ADR-0087.

**Decision — pattern:** **OF-2** — schema name **`ProductOffer`** in **`docs/api/v1/_components.yaml`**.

---

## Purpose

- **Buyer-facing** offer representation — domain-named, **not** PDP-specific.
- **First use:** **`ProductDetailResponse.offers`** (ADR-0123, ADR-0146).

## Required fields (MVP)

| Field | Notes |
| --- | --- |
| **`offerId`** | **UuidV4** |
| **`sellerName`** | Display string |
| **`priceCents`** | **MoneyCents** `$ref` |
| **`availability`** | Enum **`in_stock`** \| **`out_of_stock`** \| **`inactive`** (ADR-0125) |

## Reuse rules

- Reuse **`ProductOffer`** in other responses **only** when representation **genuinely matches**.
- **Do not** force **Cart** or **Checkout** to use **`ProductOffer`** if they need different fields or semantics (separate schemas **OPEN**).

**Related:** [ADR-0125](./0125-pdp-offer-availability-enum.md), [ADR-0087](./0087-openapi-shared-components.md).