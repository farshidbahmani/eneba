# OpenAPI: Discovery storefront pass

**Status:** accepted (2026-11-26)  
**Phase:** 6 Specifications (**AE-6f**)

**Context:** [ADR-0200](./0200-storefront-content-database-driven.md); modular authoring [ADR-0189](./0189-openapi-pass1-discovery-authoring.md); bundle/lint [ADR-0190](./0190-openapi-redocly-bundle-ci.md), [ADR-0192](./0192-openapi-spectral-ci.md).

**Decision — pattern:** **AE-6f** — extend **`v1/_components.yaml`** and **`v1/discovery.yaml`** with:

- **`discovery_storefront_shell_get`** → `StorefrontShellResponse`
- **`discovery_homepage_get`** → evolved **`HomepageResponse`** (`sections[]` only)
- Schemas: `NavigationLinkKind`, `NavigationItem`, `FooterColumn`, `FooterLink`, `HomepageSection`, `HomepageSectionType`, section content objects, `HomepageBannerSlide`
- Remove fixed-key **`HomepageResponse`** (`banner`, `bestSellers`, `deals`, `categoryShortcuts`)
- Register **`/api/v1/storefront/shell`** on **`openapi.root.yaml`**

**Related:** **SC-124**, [ADR-0200](./0200-storefront-content-database-driven.md).