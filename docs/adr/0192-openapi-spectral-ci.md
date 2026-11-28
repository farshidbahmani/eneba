# OpenAPI linting (Spectral)

**Status:** accepted (2026-11-25)  
**Phase:** 6 Specifications

**Context:** Modular OpenAPI ADR-0083; Redocly bundle ADR-0190 (**BU-1**); pass 1 ADR-0189.

**Decision — pattern:** **BU-2** — **[Spectral](https://stoplight.io/open-source/spectral)** (`extends: spectral:oas`) runs in the **same** CI job as Redocly **after** bundle.

---

## Layout

| Path | Role |
| --- | --- |
| **`docs/api/.spectral.yaml`** | Ruleset — **`extends: spectral:oas`** (no custom rules in pass 1) |
| **`docs/api/package.json`** | **`npm run lint`** (Spectral); **`npm run verify`** = bundle + lint |

## Lint targets

| Included | Reason |
| --- | --- |
| **`docs/api/v1/_components.yaml`** | Shared OpenAPI module |
| **`docs/api/v1/discovery.yaml`** | Pass 1 authored operations |
| **`docs/api/v1/identity.yaml`** | Pass 2 Identity operations (ADR-0193) |
| **`docs/api/v1/order.yaml`** | Pass 3 Order operations (ADR-0194) |
| **`docs/api/v1/payment.yaml`** | Pass 4 Payment operation (ADR-0195) |
| **`docs/api/v1/catalog.yaml`**, **`inventory.yaml`** | Intentional stubs (`paths: {}`) |
| **`docs/api/v1/meta.yaml`** | Pass 5 health (ADR-0196) |
| **`docs/api/dist/openapi.bundled.yaml`** | Resolved single artifact reviewers consume |

| Excluded | Reason |
| --- | --- |
| **`docs/api/openapi.root.yaml`** | Redocly composition shell — path **`$ref`** keys are not valid standalone OAS path items for Spectral |
| **`docs/api/v1/problems.yaml`** | Problem-type **registry** (ADR-0181), not an OpenAPI document |

When new **`v1/*.yaml`** modules are authored (Identity, Order, …), add them to **`npm run lint`** until a glob-based script is adopted.

## CI

- **Same workflow** as ADR-0190: [`.github/workflows/api-contract-bundle.yml`](../.github/workflows/api-contract-bundle.yml).
- Order: **`npm ci`** → **`npm run verify`** (`bundle` then **`lint`**).
- **Fail** the job on Spectral **errors** (default severity; **warnings** do not fail in pass 1).

## Local

```bash
cd docs/api && npm ci && npm run verify
```

**OPEN (later passes):** custom Spectral rules (operationId, relative Problem types), **`--fail-severity warn`**, lint generated TS types.

**Related:** [ADR-0190](./0190-openapi-redocly-bundle-ci.md), [ADR-0083](./0083-modular-openapi-contract-first.md), [ADR-0189](./0189-openapi-pass1-discovery-authoring.md).