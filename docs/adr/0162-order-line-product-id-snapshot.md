# `OrderLine.productId` snapshot field

**Status:** accepted (2026-11-25)  
**Phase:** 6 Specifications

**Context:** Order line snapshots ADR-0032; order detail ADR-0158; public ids ADR-0107.

**Decision — pattern:** **SN-1** — expose **`productId`** on **`OrderLine`** from the order-time snapshot.

---

## OpenAPI (`OrderLine`)

| Field | Schema |
| --- | --- |
| **`productId`** | **`$ref: UuidV4`** — product id at **purchase** time |

## Rules

- **Persist** at order creation with other line snapshots (ADR-0032).
- **Immutable** for the life of the order; display uses snapshot, not live catalog id drift.
- Enables PDP/links and support traceability without joining live catalog for historical lines.

**Related:** [ADR-0158](./0158-order-detail-response-schema.md), [ADR-0032](./0032-order-line-snapshots.md), [ADR-0152](./0152-product-card-product-id-uuid.md).