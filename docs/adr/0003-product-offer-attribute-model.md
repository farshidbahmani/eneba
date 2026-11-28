# Product vs offer attributes (platform and region)

**Status:** accepted (2026-11-25)

**Context:** The assignment requires store filters (e.g. platform, region, price), a product page with multiple seller offers, and Eneba-like browsing. We need a clear split between what is being sold and who sells it at what price.

**Decision:**

- **Platform** and **Region** belong to **Product** only.
- Each **Product** is one purchasable edition/variant (e.g. *Game X / Steam / EU*).
- If platform or region differs, that is a **separate Product** (not one product with mixed dimensions).
- **Offers** belong to one Product; they differ by **Seller**, **Price**, and **availability/stock** (key inventory).
- **Store filters:** platform, region, and other product-level facets filter **Products**.
- **Price** filtering and sorting compare **Offers** (e.g. lowest offer price for a product, or offers within a price band).

**Trade-offs (for later database design — not finalized here):**

| Trade-off | Choice implication |
| --- | --- |
| Same game title on many platforms/regions | More Product rows; may want a optional display grouping (title family) for UX without merging inventory |
| Price sort on store listing | Listings must resolve an aggregate per product (typically **minimum active offer price**) while filters still hit product attributes |
| Search by name | Product name/search index is primary; offer rows are not separate search documents |
| Key inventory | Keys attach to **Offer** (seller-specific pool), not Product aggregate |
| Duplicated product metadata | Acceptable denormalization per variant vs shared “title” entity — **OPEN** until ER design |

**Consequences:** Cart and order lines must reference a specific **Offer** (price, seller, stock). Checkout allocates keys from that offer’s pool only.