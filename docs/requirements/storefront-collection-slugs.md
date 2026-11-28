# Storefront product collection slugs

**Status:** normative for storefront configuration (ADR-0200 **SF-1**)  
**Related:** [`storefront-collection-slugs` data](../api/examples/homepage-section-content.json), [ADR-0200](../adr/0200-storefront-content-database-driven.md), [ADR-0017](../adr/0017-best-sellers-homepage-block.md), [ADR-0168](../adr/0168-homepage-deals-max-count.md)

Homepage **`product_rail`** sections reference a row in **`storefront_product_collection`** via **`content.collectionSlug`**. The slug selects **how** Discovery resolves **`content.items`**; the section **type** stays **`product_rail`** for all rails.

| Slug | `rule_type` (PostgreSQL) | Example section title | Resolution rule | Data source | Limits |
| --- | --- | --- | --- | --- | --- |
| **`best-sellers`** | `sales_rank` | Best sellers | Order live catalog by **`catalog_product.sales_count` DESC**, tie-break **`id` ASC** | **`catalog_product`** (`sales_count` per [ADR-0017](../adr/0017-best-sellers-homepage-block.md)) | **8** cards max |
| **`deals`** | `deal_curation` | Deals | Products with **`is_deal = true`**, order by **`storefront_product_collection_item.sort_order`** | **`catalog_product`** + **`storefront_product_collection_item`** ([ADR-0168](../adr/0168-homepage-deals-max-count.md) **HO-1**) | **12** cards max |
| **`featured`** | `manual` | Featured | Products listed in **`storefront_product_collection_item`**, order by **`sort_order`** | **`storefront_product_collection_item`** only | Configured in admin |

## Configuration expectations

- Each slug **MUST** exist exactly once in **`storefront_product_collection`** when used on the homepage.
- **`best-sellers`:** **no** collection_item rows required (rule reads catalog).
- **`deals`:** collection_item rows **MUST** list curated deal product ids in display order (may include non-deal ids; server **skips** products where `is_deal` is false).
- **`featured`:** collection_item rows **MUST** define the full membership list.

## PHPUnit traceability

**AC-064** asserts rails resolve through these slugs and respect row limits for **`best-sellers`** and **`deals`**. PHPUnit uses `StorefrontTestFixtures` with fixed slugs; production uses admin-configured collections.