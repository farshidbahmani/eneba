# Acceptance criteria (MVP)

**Status:** Phase 6 **approved**; storefront layout **AE-11** accepted (2026-11-26 — [ADR-0200](../adr/0200-storefront-content-database-driven.md), [ADR-0201](../adr/0201-acceptance-criteria-storefront-layout-batch.md)). **AC-001–058** locked; **AC-059–068** locked; **AC-030–034** **retired**. **AC-069+** for F-STYLE E2E / cross-cutting **OPEN**.  
**Governance:** [ADR-0084](../adr/0084-acceptance-criteria-document.md), [ADR-0085](../adr/0085-acceptance-criterion-format.md), batches through [ADR-0201](../adr/0201-acceptance-criteria-storefront-layout-batch.md).  
**Assignment baseline:** [`official-assignment-summary.md`](official-assignment-summary.md) (traceability summary; criteria live **here**).

## ID registry rules

| Rule | Description |
| --- | --- |
| **Format** | `AC-###` (three-digit, zero-padded) |
| **Stability** | IDs do not change when wording or section order changes |
| **Retirement** | Mark retired criteria; **never** reuse the ID |
| **Next ID** | **AC-069** ([ADR-0201](../adr/0201-acceptance-criteria-storefront-layout-batch.md)) |

## Criterion format ([ADR-0085](../adr/0085-acceptance-criterion-format.md))

| Style | Use for |
| --- | --- |
| **MUST** (RFC-style) | API, validation, authz, security, concurrency, system invariants |
| **Given/When/Then** | E2E journeys: auth, checkout, pay, reservation expiry, key delivery |

**Rules:** one verifiable behavior per `AC-###`; objective wording; map to tests without requiring Gherkin for all.

Each entry includes at minimum:

- **ID** — `AC-###`
- **Criterion** — MUST block or Gherkin scenario
- **Traces to** — `F-*`, `PR-*`, `AR-*`, ADR, OpenAPI `operationId` (when known)
- **Verification** — manual / PHPUnit / E2E (**mapping OPEN**)

**API error criteria ([ADR-0182](../adr/0182-acceptance-criteria-error-citations.md) — pattern **AC-1**):** each failure **`AC-###`** **MUST** include **`operationId`**, **HTTP status**, and Problem **`relativeType`** from [`problems.yaml`](../api/v1/problems.yaml). Example: `discovery_products_list` → **422** → `/problems/discovery/invalid-filter`.

---

## F-STORE — Store catalog, filters, sort

### AC-001

- **Criterion:** **`discovery_products_list`** (`GET /api/v1/products` with default pagination) **MUST** return **HTTP 200** and a body conforming to the paginated discovery listing contract (`items` of **`ProductCard`**, `total`, `limit`, `offset` per ADR-0097).
- **Traces to:** F-STORE, SC-017+, ADR-0098, ADR-0096
- **Verification:** PHPUnit integration (OPEN)

### AC-005

- **Criterion:** **`discovery_products_list`** with **two** valid values for the same facet (e.g. repeated `platform=pc` and `platform=ps5`) **MUST** return **HTTP 200** and include only products whose facet matches **at least one** supplied value (**OR** within the dimension — ADR-0131).
- **Traces to:** F-STORE, SC-050, ADR-0131, ADR-0117
- **Verification:** PHPUnit integration (OPEN)

### AC-006

- **Criterion:** **`discovery_products_list`** with valid **`platform`** and **`genre`** filters together **MUST** return **HTTP 200** and include only products matching **both** dimensions (**AND** across dimensions — ADR-0131).
- **Traces to:** F-STORE, ADR-0131, ADR-0011
- **Verification:** PHPUnit integration (OPEN)

### AC-007

- **Criterion:** **`discovery_products_list`** with **only** `minPriceCents`, **only** `maxPriceCents`, or **both** set to valid **`MoneyCents`** values **MUST** return **HTTP 200** and include only products whose **`listingPriceCents`** satisfies the applied bound(s), including open-ended ranges (ADR-0173).
- **Traces to:** F-STORE, SC-096, ADR-0173, ADR-0174
- **Verification:** PHPUnit integration (OPEN)

### AC-008

- **Criterion:** **`discovery_products_list`** with valid filters that match **no** listing-eligible products **MUST** return **HTTP 200** with `items: []` and `total: 0` (**FM-1** — ADR-0176), not **404**.
- **Traces to:** F-STORE, SC-099, ADR-0176
- **Verification:** PHPUnit integration (OPEN)

### AC-009

- **Criterion:** **`discovery_products_list`** with `sort=price_asc` **MUST** return **HTTP 200** with items ordered by **`listingPriceCents`** ascending; ties **MUST** break by **`productId`** ascending (ADR-0150, ADR-0151).
- **Traces to:** F-STORE, ADR-0150, ADR-0151, ADR-0011
- **Verification:** PHPUnit integration (OPEN)

### AC-010

- **Criterion:** **`discovery_products_list`** with an unsupported **`genre`** token **MUST** respond with **HTTP 422** and Problem **`type`** **`/problems/discovery/invalid-filter`**.
- **Traces to:** F-STORE, SC-051, ADR-0132, ADR-0139
- **Verification:** PHPUnit integration (OPEN)

### AC-011

- **Criterion:** **`discovery_products_list`** with **`minPriceCents` > `maxPriceCents`** **MUST** respond with **HTTP 422** and Problem **`type`** **`/problems/discovery/invalid-filter`**.
- **Traces to:** F-STORE, ADR-0132, ADR-0173
- **Verification:** PHPUnit integration (OPEN)

### AC-012

- **Criterion:** **`discovery_products_list`** with **`limit`** above the endpoint maximum **MUST** respond with **HTTP 422** and Problem **`type`** **`/problems/pagination/invalid-query`**.
- **Traces to:** F-STORE, SC-056, SC-057, ADR-0136, ADR-0137
- **Verification:** PHPUnit integration (OPEN)

---

## F-HOME — Homepage blocks

### AC-002

- **Criterion:** **`discovery_homepage_get`** (`GET /api/v1/homepage`) **MUST** return **HTTP 200** and **`HomepageResponse`** with ordered database-driven **`sections[]`** (ADR-0100, ADR-0200).
- **Traces to:** F-HOME, ADR-0100, ADR-0010, ADR-0200
- **Verification:** PHPUnit integration (OPEN)

### AC-030 **(RETIRED 2026-11-26)**

- **Former:** HE-3 four fixed top-level keys — superseded by **AC-062** ([ADR-0201](../adr/0201-acceptance-criteria-storefront-layout-batch.md)).

### AC-031 **(RETIRED 2026-11-26)**

- **Former:** empty **`bestSellers`** / **`deals`** arrays — superseded by **AC-067**.

### AC-032 **(RETIRED 2026-11-26)**

- **Former:** **`banner: null`** — superseded by **AC-066**.

### AC-033 **(RETIRED 2026-11-26)**

- **Former:** deals cap on legacy shape — superseded by **AC-064**.

### AC-034 **(RETIRED 2026-11-26)**

- **Former:** HL-3 five frozen shortcuts — superseded by **AC-065**.

---

## F-HOME — Database-driven storefront layout (ADR-0200)

### AC-059

- **Criterion:** **`discovery_storefront_shell_get`** (`GET /api/v1/storefront/shell`) **MUST** return **HTTP 200** and **`StorefrontShellResponse`** with **`navigation`** containing at least the items defined in storefront seed data.
- **Traces to:** F-HOME, F-STYLE, SC-124, ADR-0200
- **Verification:** PHPUnit integration (OPEN)

### AC-060

- **Criterion:** When seed data defines nested nav entries, **`discovery_storefront_shell_get`** **`navigation`** **MUST** expose them via **`children`** on the parent **`NavigationItem`** (server **MUST NOT** flatten the tree). Each item **MUST** expose **`linkKind`** (`spa_route`, `category_menu`, or `listing_filter`) and **`href`** consistent with that kind per seed configuration.
- **Traces to:** F-HOME, SC-124, ADR-0200
- **Verification:** PHPUnit integration (OPEN)

### AC-061

- **Criterion:** **`discovery_storefront_shell_get`** **MUST** return **HTTP 200** with **`footer`** containing at least one **`FooterColumn`** and one link per seeded column.
- **Traces to:** F-HOME, F-STYLE, SC-124, ADR-0200
- **Verification:** PHPUnit integration (OPEN)

### AC-062

- **Criterion:** **`discovery_homepage_get`** **MUST** return **HTTP 200** with top-level **`sections`** ordered by ascending **`sortOrder`** (tie-break **`id`** ascending).
- **Traces to:** F-HOME, SC-124, ADR-0200
- **Verification:** PHPUnit integration (OPEN)

### AC-063

- **Criterion:** Homepage sections marked **`visible: false`** in PostgreSQL **MUST NOT** appear in **`discovery_homepage_get`** **`sections`**.
- **Traces to:** F-HOME, SC-124, ADR-0200
- **Verification:** PHPUnit integration (OPEN)

### AC-064

- **Criterion:** A homepage section with **`type: product_rail`** **MUST** include **`content.collectionSlug`** from PostgreSQL and **`content.items`** resolved from that collection’s configuration (not separate section types for best sellers, deals, or featured). The seeded **`best-sellers`** slug **MUST** yield at most **8** cards (ADR-0017); **`deals`** at most **12** cards with **`isDeal: true`** (ADR-0168); **`featured`** (or equivalent seeded slug) **MUST** follow its collection seed order.
- **Traces to:** F-HOME, ADR-0017, ADR-0168, SC-124, ADR-0200
- **Verification:** PHPUnit integration (OPEN)

### AC-065

- **Criterion:** A homepage section with **`type: category_shortcuts`** **MUST** return **`items`** from PostgreSQL seed rows (**`label`** + **`genre`** or equivalent); **MUST NOT** rely on frozen HL-3 pairs in API or frontend code.
- **Traces to:** F-HOME, SC-124, ADR-0200
- **Verification:** PHPUnit integration (OPEN)

### AC-066

- **Criterion:** A visible **`type: banner`** section **MUST** return **`content.banners`** as visible slides ordered by ascending **`sortOrder`**, each with **`imageUrl`** and **`href`**. When no banner slides are visible in PostgreSQL, **`discovery_homepage_get`** **MUST NOT** include a **`type: banner`** section.
- **Traces to:** F-HOME, ADR-0130, SC-124, ADR-0200
- **Verification:** PHPUnit integration (OPEN)

### AC-067

- **Criterion:** For **`product_rail`** sections, PostgreSQL **`hideWhenEmpty`** **MUST** default to **`true`** in seeds unless explicitly overridden. When **`hideWhenEmpty`** is **`true`** and **`content.items`** would be empty, the section **MUST** be omitted. When **`hideWhenEmpty`** is **`false`** and the rail is empty, the section **MUST** be included with **`content.items: []`** (**HTTP 200**, never **`null`**).
- **Traces to:** F-HOME, ADR-0143 (spirit), SC-124, ADR-0200
- **Verification:** PHPUnit integration (OPEN)

---

## F-SEARCH — Global search

### AC-003

- **Criterion:** **`discovery_products_search`** (`GET /api/v1/search/products` with valid required **`q`** and default pagination) **MUST** return **HTTP 200** and a paginated **`ProductCard`** result envelope (ADR-0099, ADR-0118).
- **Traces to:** F-SEARCH, ADR-0099, ADR-0012
- **Verification:** PHPUnit integration (OPEN)

### AC-013

- **Criterion:** **`discovery_products_search`** with **`q`** omitted **MUST** respond with **HTTP 422** and Problem **`type`** **`/problems/discovery/invalid-query`**.
- **Traces to:** F-SEARCH, SC-052, ADR-0133
- **Verification:** PHPUnit integration (OPEN)

### AC-014

- **Criterion:** **`discovery_products_search`** with **`q`** blank or whitespace-only after trim **MUST** respond with **HTTP 422** and Problem **`type`** **`/problems/discovery/invalid-query`**.
- **Traces to:** F-SEARCH, ADR-0133
- **Verification:** PHPUnit integration (OPEN)

### AC-015

- **Criterion:** **`discovery_products_search`** with **`q`** of length **1** after trim **MUST** respond with **HTTP 422** and Problem **`type`** **`/problems/discovery/invalid-query`**.
- **Traces to:** F-SEARCH, SC-053, ADR-0134
- **Verification:** PHPUnit integration (OPEN)

### AC-016

- **Criterion:** **`discovery_products_search`** with **`q`** longer than **128** Unicode characters after trim **MUST** respond with **HTTP 422** and Problem **`type`** **`/problems/discovery/invalid-query`**.
- **Traces to:** F-SEARCH, SC-054, ADR-0134
- **Verification:** PHPUnit integration (OPEN)

### AC-017

- **Criterion:** **`discovery_products_search`** with an unsupported **`platform`** filter token **MUST** respond with **HTTP 422** and Problem **`type`** **`/problems/discovery/invalid-filter`**.
- **Traces to:** F-SEARCH, SC-101, ADR-0177, ADR-0132
- **Verification:** PHPUnit integration (OPEN)

### AC-020

- **Criterion:** **`discovery_products_search`** with valid **`q`** and **two** valid values for the same facet (e.g. repeated `platform`) **MUST** return **HTTP 200** and include only name-matching products whose facet satisfies **at least one** value (**OR** — ADR-0177, ADR-0131).
- **Traces to:** F-SEARCH, SC-101, ADR-0177
- **Verification:** PHPUnit integration (OPEN)

### AC-021

- **Criterion:** **`discovery_products_search`** with valid **`q`** plus valid **`platform`** and **`genre`** filters **MUST** return **HTTP 200** and include only products matching **both** dimensions (**AND** — ADR-0177).
- **Traces to:** F-SEARCH, ADR-0177, ADR-0012
- **Verification:** PHPUnit integration (OPEN)

### AC-022

- **Criterion:** **`discovery_products_search`** with valid **`q`** and valid **`minPriceCents`** / **`maxPriceCents`** **MUST** return **HTTP 200** and include only products whose **`listingPriceCents`** satisfies the bound(s) (ADR-0177, ADR-0173).
- **Traces to:** F-SEARCH, SC-101, ADR-0173
- **Verification:** PHPUnit integration (OPEN)

### AC-023

- **Criterion:** **`discovery_products_search`** with valid **`q`** and filters that match **no** listing-eligible products **MUST** return **HTTP 200** with `items: []` and `total: 0` (**SM-1** / **FM-1** — ADR-0176, SC-100).
- **Traces to:** F-SEARCH, SC-100, ADR-0176
- **Verification:** PHPUnit integration (OPEN)

### AC-024

- **Criterion:** **`discovery_products_search`** with valid **`q`** and `sort=price_asc` **MUST** return **HTTP 200** with items ordered by **`listingPriceCents`** ascending; ties **MUST** break by **`productId`** ascending (**SS-3** — ADR-0178), not by pg_trgm relevance.
- **Traces to:** F-SEARCH, SC-102, ADR-0178, ADR-0150
- **Verification:** PHPUnit integration (OPEN)

### AC-035

- **Criterion:** **`discovery_products_search`** with **`q=cyberpunk`**, default pagination, and **`sort` omitted** **MUST** return **HTTP 200** with the seeded **Cyberpunk 2077** product as **`items[0]`** when **`total` ≥ 1** (**SR-1** — ADR-0012, ADR-0154).
- **Traces to:** F-SEARCH, SC-074, ADR-0012, ADR-0154, ADR-0191
- **Verification:** PHPUnit integration (OPEN)

### AC-036

- **Criterion:** **`discovery_products_search`** with **`q=cybrpunk`**, default pagination, and **`sort` omitted** **MUST** return **HTTP 200** and **`items`** **MUST** include the seeded **Cyberpunk 2077** product (**ADR-0012** typo tolerance).
- **Traces to:** F-SEARCH, ADR-0012, ADR-0191
- **Verification:** PHPUnit integration (OPEN)

### AC-037

- **Criterion:** **`discovery_products_search`** with **`q=eldenn ring`**, default pagination, and **`sort` omitted** **MUST** return **HTTP 200** and **`items`** **MUST** include the seeded **Elden Ring** product (**ADR-0012**).
- **Traces to:** F-SEARCH, ADR-0012, ADR-0191
- **Verification:** PHPUnit integration (OPEN)

### AC-038

- **Criterion:** **`discovery_products_search`** with **`q=hogwart legacy`**, default pagination, and **`sort` omitted** **MUST** return **HTTP 200** and **`items`** **MUST** include the seeded **Hogwarts Legacy** product (**ADR-0012**).
- **Traces to:** F-SEARCH, ADR-0012, ADR-0191
- **Verification:** PHPUnit integration (OPEN)

### AC-039

- **Criterion:** **`discovery_products_search`** with **`q=redemtion`**, default pagination, and **`sort` omitted** **MUST** return **HTTP 200** and **`items`** **MUST** include the seeded **Red Dead Redemption 2** product (**ADR-0012**).
- **Traces to:** F-SEARCH, ADR-0012, ADR-0191
- **Verification:** PHPUnit integration (OPEN)

---

## F-PRODUCT — Product detail & offers

### AC-004

- **Criterion:** **`discovery_product_get`** (`GET /api/v1/products/{productId}` for a seeded catalog **`productId`**) **MUST** return **HTTP 200** and **`ProductDetailResponse`** including product metadata and **`offers`** per ADR-0123 / ADR-0146.
- **Traces to:** F-PRODUCT, ADR-0098, ADR-0018
- **Verification:** PHPUnit integration (OPEN)

### AC-018

- **Criterion:** **`discovery_product_get`** with a **malformed** `productId` path value **MUST** respond with **HTTP 422** and Problem **`type`** **`/problems/validation/invalid-uuid`**.
- **Traces to:** F-PRODUCT, SC-093, ADR-0171, ADR-0153
- **Verification:** PHPUnit integration (OPEN)

### AC-019

- **Criterion:** **`discovery_product_get`** with a **well-formed UUID v4** that does not exist in the catalog **MUST** respond with **HTTP 404** and Problem **`type`** **`/problems/not-found`**.
- **Traces to:** F-PRODUCT, SC-094, ADR-0172
- **Verification:** PHPUnit integration (OPEN)

### AC-025

- **Criterion:** **`discovery_product_get`** for a product with **multiple** active offers **MUST** return **HTTP 200** with **`offers`** ordered by **`priceCents`** ascending (ties by stable offer id ascending per ADR-0147).
- **Traces to:** F-PRODUCT, ADR-0147, ADR-0123
- **Verification:** PHPUnit integration (OPEN)

### AC-026

- **Criterion:** **`discovery_product_get`** **MUST NOT** include offers whose availability is **`inactive`** in **`offers`** (**UO-3** — ADR-0147).
- **Traces to:** F-PRODUCT, SC-044+, ADR-0147, ADR-0125
- **Verification:** PHPUnit integration (OPEN)

### AC-027

- **Criterion:** **`discovery_product_get`** for a product with active **`out_of_stock`** offers and **no** **`in_stock`** offers **MUST** return **HTTP 200** and **MAY** include those **`out_of_stock`** rows in **`offers`**.
- **Traces to:** F-PRODUCT, ADR-0147, ADR-0125
- **Verification:** PHPUnit integration (OPEN)

### AC-028

- **Criterion:** **`discovery_product_get`** for a **known** product with **no** offers to include after **UO-3** filtering **MUST** return **HTTP 200** with **`offers: []`** (**PD-200** — ADR-0170), not **404**.
- **Traces to:** F-PRODUCT, SC-092, ADR-0170
- **Verification:** PHPUnit integration (OPEN)

### AC-029

- **Criterion:** **`discovery_product_get`** for a **known** product that is **excluded** from store listing and search (**LC-1**, ADR-0169) **MUST** still return **HTTP 200** and **`ProductDetailResponse`** (**PD-200**).
- **Traces to:** F-PRODUCT, SC-091, SC-092, ADR-0169, ADR-0170
- **Verification:** PHPUnit integration (OPEN)

---

## F-CHECKOUT — Cart, payment, digital key delivery

### AC-048

- **Criterion:** **`order_cart_get`** **MUST** return **HTTP 200** and **`CartResponse`** with **`lines`** and **`subtotalCents`** (ADR-0101).
- **Traces to:** F-CHECKOUT, ADR-0101, ADR-0194
- **Verification:** PHPUnit integration (OPEN)

### AC-049

- **Criterion:** **`order_cart_lines_create`** with valid CSRF, a seeded **in_stock** **`offerId`**, and **`quantity`** in **1–5** **MUST** return **HTTP 200** and **`CartResponse`** including a line for that **`offerId`**.
- **Traces to:** F-CHECKOUT, ADR-0004, ADR-0106, ADR-0194
- **Verification:** PHPUnit integration (OPEN)

### AC-050

- **Criterion:** **`order_checkout_reviews_create`** with a non-empty cart **MUST** return **HTTP 201** and **`CheckoutReviewResponse`** with **`reviewId`**, **`lines`**, and **`totalCents`** (ADR-0025, ADR-0094).
- **Traces to:** F-CHECKOUT, ADR-0119, ADR-0194
- **Verification:** PHPUnit integration (OPEN)

### AC-051

- **Criterion:** **`order_checkout_review_commit`** with a valid unconsumed **`reviewId`** **MUST** return **HTTP 201** and **`CheckoutCommitResponse`** with **`orderId`** and **`status`** **`pending_payment`** (ADR-0094, ADR-0028).
- **Traces to:** F-CHECKOUT, ADR-0064, ADR-0194
- **Verification:** PHPUnit integration (OPEN)

### AC-052

- **Criterion:** **`payment_payment_intents_create`** for the buyer’s own order in **`pending_payment`** **MUST** return **HTTP 200** and **`PaymentIntentCreateResponse`** with **`paymentIntentId`** and **`clientSecret`** (ADR-0095, ADR-0054).
- **Traces to:** F-CHECKOUT, ADR-0120, ADR-0195
- **Verification:** PHPUnit integration (OPEN)

### AC-053

- **Criterion:** **`order_orders_list`** without an authenticated session **MUST** respond with **HTTP 401** and Problem **`type`** **`/problems/identity/auth-failed`**.
- **Traces to:** F-CHECKOUT, ADR-0044, ADR-0194
- **Verification:** PHPUnit integration (OPEN)

### AC-054

- **Criterion:** **`order_order_get`** with a well-formed **`orderId`** belonging to another buyer **MUST** respond with **HTTP 404** and Problem **`type`** **`/problems/not-found`** (ADR-0044).
- **Traces to:** F-CHECKOUT, ADR-0172, ADR-0194
- **Verification:** PHPUnit integration (OPEN)

### AC-055

- **Criterion:** **`order_checkout_review_commit`** with an already consumed **`reviewId`** **MUST** respond with **HTTP 409** and Problem **`type`** **`/problems/order/review-consumed`** (ADR-0064).
- **Traces to:** F-CHECKOUT, ADR-0165, ADR-0194
- **Verification:** PHPUnit integration (OPEN)

### AC-056

- **Criterion:** **`order_checkout_review_commit`** when cart terms no longer match the stored review **MUST** respond with **HTTP 409** and Problem **`type`** **`/problems/order/review-drift`**; **`checkoutConflicts`** **MAY** be present (ADR-0164).
- **Traces to:** F-CHECKOUT, ADR-0025, ADR-0165
- **Verification:** PHPUnit integration (OPEN)

### AC-057

- **Criterion:** **`payment_payment_intents_create`** with a well-formed UUID that does not exist (or is not owned) **MUST** respond with **HTTP 404** and Problem **`type`** **`/problems/not-found`** (ADR-0044).
- **Traces to:** F-CHECKOUT, ADR-0095, ADR-0195
- **Verification:** PHPUnit integration (OPEN)

### AC-058

- **Criterion:** **`order_cart_line_delete`** with a **malformed** **`offerId`** **MUST** respond with **HTTP 422** and Problem **`type`** **`/problems/validation/invalid-uuid`**.
- **Traces to:** F-CHECKOUT, ADR-0153, ADR-0106
- **Verification:** PHPUnit integration (OPEN)

---

## F-AUTH — Registration, sign-in, protected areas

### AC-040

- **Criterion:** **`identity_csrf_token_get`** **MUST** return **HTTP 200** and **`CsrfTokenResponse`** with non-empty **`csrfToken`** (ADR-0043).
- **Traces to:** F-AUTH, ADR-0103, ADR-0193
- **Verification:** PHPUnit integration (OPEN)

### AC-041

- **Criterion:** **`identity_auth_register`** with valid CSRF and credentials meeting ADR-0039 **MUST** return **HTTP 201** and **`AuthBuyerResponse`** with **`buyerId`** and **`email`**.
- **Traces to:** F-AUTH, ADR-0013, ADR-0193
- **Verification:** PHPUnit integration (OPEN)

### AC-042

- **Criterion:** **`identity_auth_login`** with valid CSRF and registered credentials **MUST** return **HTTP 200** and **`AuthBuyerResponse`**.
- **Traces to:** F-AUTH, ADR-0040, ADR-0193
- **Verification:** PHPUnit integration (OPEN)

### AC-043

- **Criterion:** **`identity_auth_logout`** with valid CSRF while authenticated **MUST** return **HTTP 204** (ADR-0013).
- **Traces to:** F-AUTH, ADR-0193
- **Verification:** PHPUnit integration (OPEN)

### AC-044

- **Criterion:** **`identity_auth_login`** with invalid credentials **MUST** respond with **HTTP 401** and Problem **`type`** **`/problems/identity/auth-failed`** (generic message — ADR-0039).
- **Traces to:** F-AUTH, ADR-0193, ADR-0182
- **Verification:** PHPUnit integration (OPEN)

### AC-045

- **Criterion:** **`identity_auth_register`** without a valid CSRF header **MUST** respond with **HTTP 403** and Problem **`type`** **`/problems/security/csrf-invalid`**.
- **Traces to:** F-AUTH, ADR-0043, ADR-0193
- **Verification:** PHPUnit integration (OPEN)

### AC-046

- **Criterion:** **`identity_auth_register`** with **`password`** shorter than **12** characters **MUST** respond with **HTTP 422** and **`application/problem+json`** **`ValidationProblem`** (ADR-0039).
- **Traces to:** F-AUTH, ADR-0163, ADR-0193
- **Verification:** PHPUnit integration (OPEN)

### AC-047

- **Criterion:** **`identity_password_reset_request`** with syntactically valid **`email`** **MUST** return **HTTP 204** regardless of whether the account exists (ADR-0042).
- **Traces to:** F-AUTH, ADR-0042, ADR-0193
- **Verification:** PHPUnit integration (OPEN)

---

## F-STYLE — Eneba-like styling

### AC-068

- **Criterion:** The storefront React app **MUST NOT** ship hardcoded business content for main navigation, footer links, homepage section definitions, banner copy/URLs, category shortcut labels, or curated product rail membership; it **MUST** render those solely from **`discovery_storefront_shell_get`** and **`discovery_homepage_get`** (and existing product/list/search APIs for product data).
- **Traces to:** F-STYLE, F-HOME, SC-124, ADR-0200, assignment “frontend displays only what it receives”
- **Verification:** Code review checklist + E2E against empty/reseeded DB (OPEN)

---

## Cross-cutting (non–F-*)

Security, infrastructure, and technical deliverables may receive `AC-###` entries when needed. Which `T-*` / `D-*` rows get explicit ACs — **OPEN**.