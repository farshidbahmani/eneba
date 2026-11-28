# Homepage `banner` block shape

**Status:** accepted (2026-11-25); **wire** evolved (2026-11-26) — **`HomepageBannerSlide[]`** in a **`banner`**-type section; omit section when no visible slides ([ADR-0200](./0200-storefront-content-database-driven.md))  
**Phase:** 6 Specifications

**Context:** Homepage aggregate ADR-0100; block 1 ADR-0010; same-origin ADR-0040.

**Decision — pattern:** **HBn-2** (+ **HBn-3** empty: **`banner: null`** — **legacy HE-3**, retired with ADR-0200)

---

## Active banner object

**Legacy (HE-3):** at most **one** active banner. **SF-1 (ADR-0200):** **multiple** slides per banner section (`sortOrder`, `visible`, carousel-ready).

| Field | Rule |
| --- | --- |
| **`headline`** | Required, non-empty string |
| **`subheadline`** | Optional string; **omit** when not configured |
| **`ctaLabel`** | Required, non-empty string |
| **`ctaHref`** | Required **same-origin relative path** — **not** arbitrary external URL |
| **`imageUrl`** | Required **absolute HTTPS** URL |

## Validation (contract / implementation)

- **`ctaHref`**: internal path only (prevent arbitrary external navigation).
- **`imageUrl`**: HTTPS.

## No banner configured

- Response **`banner`: `null`** (key **present**; predictable aggregate shape).
- **Do not** omit **`banner`** key for empty case.

## Out of MVP

- Banner **scheduling**, banner **CMS** (ADR-0010 OPEN retained as OUT).

**OPEN:**

- Shared schema **`HomepageBannerSlide`** in `_components.yaml` (replaces **`HomepageBanner`**)
- Allowed `ctaHref` path patterns (e.g. must start with `/`)

**Related:** [ADR-0100](./0100-homepage-aggregate-endpoint.md).