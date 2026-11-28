# OpenAPI bundling (Redocly CLI)

**Status:** accepted (2026-11-25)  
**Phase:** 6 Specifications

**Context:** Modular OpenAPI ADR-0083; pass 1 ADR-0189; CI ADR-0067; index ADR-0089.

**Decision — pattern:** **BU-1** — **[Redocly CLI](https://redocly.com/docs/cli)** bundles modular YAML into one artifact in **CI**. Spectral lint — [ADR-0192](./0192-openapi-spectral-ci.md) (**BU-2**).

---

## Layout

| Path | Role |
| --- | --- |
| **`docs/api/openapi.root.yaml`** | Composition entrypoint — **`$ref`** module **`paths`** (not a second source of operations) |
| **`docs/api/v1/*.yaml`** | Authoritative modular sources (unchanged) |
| **`docs/api/redocly.yaml`** | Redocly config (extends **recommended**; tune later) |
| **`docs/api/package.json`** | `npm run bundle` → **`@redocly/cli bundle`** |
| **`docs/api/dist/openapi.bundled.yaml`** | **Generated** output (**gitignored**; produced in CI and locally) |

## Root composition rules

- **Do not** duplicate operation bodies in **`openapi.root.yaml`** — only **`paths` `$ref`s** into modules.
- Add new modules to the root when their pass is authored (`identity.yaml`, `order.yaml`, …).
- **Exclude** Stripe webhook from the bundle (ADR-0108); **include** `meta.yaml` paths when health pass is authored.

## CI

- **GitHub Actions** job on PR/push when **`docs/api/**`** changes (ADR-0067 spirit).
- Steps: **`npm ci`** in **`docs/api`**, **`npm run verify`** — **fail** if Redocly bundle or Spectral errors ([ADR-0192](./0192-openapi-spectral-ci.md)).

## Local

```bash
cd docs/api && npm ci && npm run verify
```

**Related:** [ADR-0189](./0189-openapi-pass1-discovery-authoring.md), [ADR-0083](./0083-modular-openapi-contract-first.md), [ADR-0181](./0181-problem-type-openapi-registry-file.md).