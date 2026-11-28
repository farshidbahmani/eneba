# Order line snapshots

**Status:** accepted (2026-11-25)

**Context:** Price snapshot (ADR-0023). Order detail content (ADR-0018, ADR-0006). Immutable purchase record.

**Decision — at order creation**, each order line stores (in addition to **`priceCents`**, quantity, offer/product foreign keys):

| Field | Snapshot |
| --- | --- |
| **Product ID** | Yes — public **`productId`** on wire (ADR-0162) |
| Product title | Yes |
| Platform | Yes |
| Region | Yes |
| Genre | Yes |
| Seller display name | Yes |
| Offer ID | Yes (reference / traceability only) |
| Thumbnail URL | Yes |

**Decision — consumption:**

- Order history and order detail use **snapshots only** for display of purchased items.
- **Never** rely on live Product/Offer/Seller records to reconstruct historical line presentation.
- Catalog changes **do not** mutate existing orders.

**Wire (public API):** **`OrderLine`** — [ADR-0158](./0158-order-detail-response-schema.md).

**OPEN:**

- Edition string vs separate platform/region fields on detail UX
- Publisher/developer on order line (not requested)

**Trade-offs:**

| Topic | Implication |
| --- | --- |
| Denormalization | Wider order_line table; simpler reads |
| Thumbnail URL | May break if CDN paths change; acceptable audit trade-off |
| Offer deleted later | Snapshot still renders |