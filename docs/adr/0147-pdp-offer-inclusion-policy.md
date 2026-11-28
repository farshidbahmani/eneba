# PDP offer inclusion policy

**Status:** accepted (2026-11-25)  
**Phase:** 6 Specifications

**Context:** Availability enum ADR-0125; PDP shape ADR-0146; cart/checkout ADR-0035, ADR-0004.

**Decision — pattern:** **UO-3** — return **active** offers only; **exclude `inactive`** from the public PDP.

---

## Included in `ProductDetailResponse.offers`

| `availability` | In response |
| --- | --- |
| **`in_stock`** | **Yes** — **purchasable** when backend revalidation passes |
| **`out_of_stock`** | **Yes** — visible; **not** purchasable |
| **`inactive`** | **No** — **omit** from public PDP (seller-deactivated) |

## Sorting

- Returned offers sorted by **`priceCents` ascending** (ADR-0123, ADR-0018).
- Tie-breaker unchanged (offer id ascending per ADR-0018 unless superseded).

## Authorization vs information

- PDP **`availability`** is **informational** only.
- **Backend MUST revalidate** offer status and stock on **cart mutations** and **checkout** (ADR-0035).
- PDP data is **not** a reservation or purchase guarantee.

## Schema

- **`ProductOffer`** and **`availability`** enum **unchanged** (ADR-0125, ADR-0126); filtering is a **read-model** rule, not a new enum value.

**Related:** [ADR-0125](./0125-pdp-offer-availability-enum.md), [ADR-0146](./0146-pdp-openapi-schema-composition.md), [ADR-0123](./0123-pdp-response-shape.md).