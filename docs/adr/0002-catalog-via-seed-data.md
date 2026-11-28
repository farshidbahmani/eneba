# Catalog and inventory via seed data only

**Status:** superseded for operations ([ADR-0205](./0205-no-automatic-catalog-seeds.md), [ADR-0203](./0203-admin-panel-storefront-writes.md)); retained for history

**Context:** The official assignment requires a multi-seller product page and digital key delivery but does not require seller or admin UIs. The team prioritizes depth on checkout, inventory allocation, transactional consistency, concurrency, and secure key delivery (**E-DEPTH**).

**Decision:** Populate products, seller offers, pricing, and digital key inventory using **database fixtures** and optional **one-off scripts** only. **No seller portal** and **no admin UI** in assignment scope.

**Constraints:** Seed data must be realistic enough to show **competing offers** on the same product and the full **purchase → key delivery** path. Data-loading code lives **outside core domain logic** (clear boundary) so staff admin or seller portals could be added later without rewriting checkout/inventory rules.

**Out of scope (unless explicitly added later):** seller self-service, admin dashboards, manual catalog editing in production.

**Facet values** in fixtures **MUST** match OpenAPI **`Platform`**, **`Region`**, **`Genre`** enums — [ADR-0140](./0140-discovery-facet-enums.md). Homepage **`categoryShortcuts`** genre/label pairs — [ADR-0142](./0142-homepage-category-shortcut-labels.md). Homepage **`deals`** order follows fixture curation order — [ADR-0168](./0168-homepage-deals-max-count.md).