# OpenAPI pass 1 — Discovery module

**Status:** accepted (2026-11-25)  
**Phase:** 6 Specifications

**Context:** Authoring order ADR-0090; acceptance batches ADR-0183–0188; pause at **AC-035**; modular OpenAPI ADR-0083; Discovery scope ADR-0111.

**Decision — pattern:** **AE-6** — **pause** new **`AC-###`** rows; **author pass 1** artifacts:

1. **`docs/api/v1/_components.yaml`** — shared schemas required by Discovery and Problem handling (ADR-0087 baseline).
2. **`docs/api/v1/discovery.yaml`** — all operations in ADR-0111 with query params, responses, and **`$ref`** to components + **`problems.yaml`**.

---

## Rules

- **`problems.yaml`** already seeded (ADR-0181); wire error responses to registry **`relativeType`** values.
- **Order / Identity / Payment** modules remain **stub** or **unauthored** in pass 1; minimal **placeholder** shared types in `_components.yaml` **allowed** if ADR-0087 lists them before `order.yaml` pass.
- **Resume `AC-###` population** after Discovery contract is reviewable (or in parallel with implementation PRs).
- **Authored (2026-11-25):** [`docs/api/v1/_components.yaml`](../api/v1/_components.yaml), [`docs/api/v1/discovery.yaml`](../api/v1/discovery.yaml).
- **Bundling / Spectral CI:** [ADR-0190](./0190-openapi-redocly-bundle-ci.md), [ADR-0192](./0192-openapi-spectral-ci.md).

**Related:** [ADR-0090](./0090-openapi-authoring-order.md), [ADR-0111](./0111-discovery-openapi-module-scope.md), [ADR-0188](./0188-acceptance-criteria-homepage-behavior-batch.md).