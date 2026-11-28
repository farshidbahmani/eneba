# Shared `CheckoutConflict` and Problem `checkoutConflicts` extension

**Status:** accepted (2026-11-25)  
**Phase:** 6 Specifications

**Context:** Checkout drift ADR-0025; Problem ADR-0122, ADR-0055; review consumption ADR-0064; offer ids ADR-0106.

**Decision — pattern:** **CC-1** — line-level conflicts with optional cent diffs.

---

## `CheckoutConflict` (`_components.yaml`)

| Property | Type | Rule |
| --- | --- | --- |
| **`offerId`** | **`$ref: UuidV4`** | Cart/review line offer |
| **`field`** | string | What drifted — API name (see below) |
| **`expectedCents`** | integer, optional | Snapshot/review value in EUR cents when **`field`** is price-related |
| **`actualCents`** | integer, optional | Current value in EUR cents when **`field`** is price-related |

### `field` values (MVP)

| **`field`** | **`expectedCents` / `actualCents`** |
| --- | --- |
| **`unitPriceCents`** | **Required** when present |
| **`lineTotalCents`** | **Required** when present |
| **`availability`** | **Omit** (stock / purchasability drift) |
| **`quantity`** | **Omit** (allowed qty vs requested) |

Use **integer EUR cents** only; no `currency` field (ADR-0114).

## `checkoutConflicts` extension

On **HTTP 409** Problem responses when checkout **review drift** blocks order create (ADR-0025, ADR-0055):

- **`checkoutConflicts`:** array of **`$ref: CheckoutConflict`**
- Include **only** conflicting lines.
- When conflict is **not** line-diff shaped (e.g. consumed **`reviewId`** — ADR-0064): **omit** **`checkoutConflicts`**.

**Example:**

```json
{
  "type": "/problems/order/review-drift",
  "title": "Checkout conflict",
  "status": 409,
  "detail": "Cart terms changed since review.",
  "checkoutConflicts": [
    {
      "offerId": "550e8400-e29b-41d4-a716-446655440000",
      "field": "unitPriceCents",
      "expectedCents": 1999,
      "actualCents": 2499
    }
  ]
}
```

**Problem `type`:** drift uses **`/problems/order/review-drift`** — [ADR-0165](./0165-checkout-409-problem-types.md). Consumed review → **`/problems/order/review-consumed`** (no **`checkoutConflicts`**).

**Related:** [ADR-0025](./0025-checkout-review-id-and-drift.md), [ADR-0122](./0122-problem-json-schema.md), [ADR-0163](./0163-validation-error-schema.md), [ADR-0165](./0165-checkout-409-problem-types.md).