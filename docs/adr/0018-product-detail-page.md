# Product detail page (PDP)

**Status:** accepted (2026-11-25)

**Context:** F-PRODUCT requires product details and multiple seller offers with comparison. Product attributes are product-level (ADR-0003); images per ADR-0015.

**Decision — PDP product metadata (API section separate from offers):**

| Field | MVP |
| --- | --- |
| Title | **Yes** |
| Platform | **Yes** |
| Region | **Yes** |
| Genre / category | **Yes** |
| Long description | **Yes** |
| Full-size cover image URL | **Yes** |
| Release date | **Yes** |
| Publisher | **Yes** |
| Developer | **Yes** when present in seed data |
| System requirements | **No** |
| PEGI / age rating | **No** |

**Decision — offers list (separate API section):**

- Default sort: **price ascending** (`priceCents`).
- Tie-break: **deterministic** when prices equal (recommend **offer ID ascending** unless superseded in API design).
- Each row exposes: **seller**, **unit price**, **availability / stock status**, and other fields needed to choose (exact DTO **OPEN** in API contract phase).
- **Unavailable** offers are **not purchasable**; PDP lists **active** offers per **`availability`** — [ADR-0125](./0125-pdp-offer-availability-enum.md), [ADR-0147](./0147-pdp-offer-inclusion-policy.md).

**Decision — structure:**

- PDP response **separates** product metadata from competing **offers** (not a single undifferentiated blob).

**OPEN:**

- Whether PDP shows `listingPriceCents` summary at product level
- Offer inactivity rules beyond stock = 0
- Description format (plain text vs sanitized HTML)