# API contract (MVP)

This folder holds the **contract-first** REST API specification for the marketplace application (Phase 6 **approved** — [ADR-0199](../adr/0199-phase-6-spec-discovery-complete.md)).

## Authoritative source of truth

The **modular OpenAPI 3.1** documents below are the **authoritative** definition of **application API behavior** for the MVP. Implement endpoints only after the relevant contract is defined and reviewed.

- Application routes use the **`/api/v1`** prefix ([ADR-0060](../adr/0060-api-v1-prefix.md)).
- Errors use **RFC 9457** `application/problem+json` ([ADR-0055](../adr/0055-api-problem-details.md), [ADR-0086](../adr/0086-problem-details-type-uris.md)).

This **README** is an **index and workflow guide**. It does **not** define operations; operations live in the OpenAPI modules.

## Architecture references

- [ADR-0083 — Modular OpenAPI (contract-first)](../adr/0083-modular-openapi-contract-first.md)
- [ADR-0087 — Shared OpenAPI components](../adr/0087-openapi-shared-components.md)
- [ADR-0088 — `operationId` naming](../adr/0088-openapi-operation-id-naming.md)

## Authoring order (pass 1)

1. [`v1/_components.yaml`](v1/_components.yaml) — shared schemas first ([ADR-0090](../adr/0090-openapi-authoring-order.md)).
2. [`v1/problems.yaml`](v1/problems.yaml) — Problem `type` registry ([ADR-0181](../adr/0181-problem-type-openapi-registry-file.md)).
3. [`v1/discovery.yaml`](v1/discovery.yaml) — public read APIs (F-STORE, F-HOME, F-SEARCH, F-PRODUCT).
4. Then **Identity** → **Order** / checkout → **Payment** (and other modules as needed).

`inventory.yaml` is a **stub** (no public HTTP in MVP).

## Contract-first workflow

1. Change the **relevant OpenAPI module** (and shared components if needed).
2. Get contract review in the **same PR** as the Symfony/React implementation.
3. Link **AC-###** acceptance criteria and tests to **`operationId`s** where applicable.

## API version `v1` modules

| Context | OpenAPI module |
| --- | --- |
| Identity | [`v1/identity.yaml`](v1/identity.yaml) |
| Catalog | [`v1/catalog.yaml`](v1/catalog.yaml) |
| Discovery | [`v1/discovery.yaml`](v1/discovery.yaml) |
| Inventory | [`v1/inventory.yaml`](v1/inventory.yaml) |
| Order | [`v1/order.yaml`](v1/order.yaml) |
| Payment | [`v1/payment.yaml`](v1/payment.yaml) |
| Meta (health) | [`v1/meta.yaml`](v1/meta.yaml) — cross-cutting; [ADR-0104](../adr/0104-health-openapi-meta-module.md) |

## Shared components

- [`v1/_components.yaml`](v1/_components.yaml) — reusable schemas (e.g. `MoneyCents`, `Pagination`, `ProductCard`, `Problem`).
- [`v1/problems.yaml`](v1/problems.yaml) — normative relative Problem `type` paths ([ADR-0181](../adr/0181-problem-type-openapi-registry-file.md)).

## Other surfaces

- **Stripe webhook** — [`webhooks/stripe.md`](webhooks/stripe.md) ([ADR-0108](../adr/0108-stripe-webhook-markdown-spec.md), [ADR-0061](../adr/0061-stripe-webhook-route.md)).

**Pass 1 (Discovery):** [`v1/_components.yaml`](v1/_components.yaml), [`v1/discovery.yaml`](v1/discovery.yaml) — [ADR-0189](../adr/0189-openapi-pass1-discovery-authoring.md).

**Pass 2 (Identity):** [`v1/identity.yaml`](v1/identity.yaml) — [ADR-0193](../adr/0193-openapi-pass2-identity-authoring.md).

**Pass 3 (Order):** [`v1/order.yaml`](v1/order.yaml) — [ADR-0194](../adr/0194-openapi-pass3-order-authoring.md).

**Pass 4 (Payment):** [`v1/payment.yaml`](v1/payment.yaml) — [ADR-0195](../adr/0195-openapi-pass4-payment-authoring.md).

**Pass 5 (Meta / health):** [`v1/meta.yaml`](v1/meta.yaml) — [ADR-0196](../adr/0196-openapi-pass5-meta-health-authoring.md).

**Examples (non-normative):** [`examples/homepage-section-content.json`](examples/homepage-section-content.json) — `HomepageSection.content` shapes (ADR-0200).

**Storefront collections:** collection slug rules — [`../requirements/storefront-collection-slugs.md`](../requirements/storefront-collection-slugs.md).

## Bundling (Redocly)

- **Root:** [`openapi.root.yaml`](openapi.root.yaml) composes module paths (ADR-0190 **BU-1**).
- **Local:** `cd docs/api && npm ci && npm run verify` → bundle + Spectral lint ([ADR-0192](../adr/0192-openapi-spectral-ci.md) **BU-2**).
- **CI:** [`.github/workflows/api-contract-bundle.yml`](../.github/workflows/api-contract-bundle.yml) on `docs/api/**` changes.