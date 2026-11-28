# Checkout `operationId` naming

**Status:** accepted (2026-11-25)  
**Phase:** 6 Specifications

**Context:** Checkout paths ADR-0094; operationId rules ADR-0088, ADR-0091, ADR-0092; Order module ADR-0110.

**Decision — pattern:** **CK-1**

---

## Normative operation IDs

| operationId | HTTP |
| --- | --- |
| **`order_checkout_reviews_create`** | `POST /api/v1/checkout/reviews` |
| **`order_checkout_review_commit`** | `POST /api/v1/checkout/reviews/{reviewId}/commit` |

## Rules

- Context prefix **`order_`**.
- **`checkout`** segment distinguishes checkout from other Order operations.
- **Plural** `reviews` for **collection** creation; **singular** `review` for one **`{reviewId}`** action.
- **Stable** IDs independent of future HTTP method or URL changes (ADR-0088).
- **snake_case** throughout.

**No change** to paths or checkout **behavior** in ADR-0094.

**Related:** [ADR-0094](./0094-checkout-url-paths.md), [ADR-0092](./0092-openapi-operation-resource-nouns.md).