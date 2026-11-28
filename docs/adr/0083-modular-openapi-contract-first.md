# API contract: modular OpenAPI 3.1 (contract-first)

**Status:** accepted (2026-11-25)  
**Phase:** 6 Specifications

**Context:** Bounded contexts ADR-0050; `/api/v1` ADR-0060; errors ADR-0055; Stripe webhook ADR-0061.

**Decision — pattern:** **C2 — Contract-first modular OpenAPI 3.1**, aligned with the **six bounded contexts**.

---

## Module layout

| File | Owning context |
| --- | --- |
| `docs/api/v1/identity.yaml` | Identity |
| `docs/api/v1/catalog.yaml` | Catalog |
| `docs/api/v1/discovery.yaml` | Discovery |
| `docs/api/v1/inventory.yaml` | Inventory |
| `docs/api/v1/order.yaml` | Order |
| `docs/api/v1/payment.yaml` | Payment |

Plus root index **[`docs/api/README.md`](../api/README.md)** — [ADR-0089](./0089-api-contract-readme-index.md) that:

- Lists the modules
- States they form the **authoritative** MVP API contract
- Explains how reviewers trace assignment requirements to operations

**Decision — source of truth:**

- OpenAPI specifications are the **source of truth** for the **MVP application API** contract.
- **Define and review** contracts **before** implementing corresponding endpoints.
- **Update** the relevant OpenAPI module in the **same PR** when an API contract changes.

**Decision — scope rules:**

- Endpoint definitions live in the **owning** bounded-context module.
- **Do not invent** public HTTP endpoints for contexts that only expose **internal Application-level** interfaces — Inventory stub: [ADR-0090](./0090-openapi-authoring-order.md).

**Decision — frozen API boundaries:**

- Application endpoints under **`/api/v1`** (ADR-0060).
- Errors use **RFC 9457** `application/problem+json` (ADR-0055).
- **Stripe webhook** remains **outside** `/api/v1` — [ADR-0061](./0061-stripe-webhook-route.md) (documented separately from the v1 modules **OPEN**).

**Related:** [ADR-0050](./0050-bounded-contexts.md), [ADR-0055](./0055-api-problem-details.md), [ADR-0060](./0060-api-v1-prefix.md).

**OPEN:**

- Shared components — [ADR-0087](./0087-openapi-shared-components.md)
- **Bundling:** Redocly CLI — [ADR-0190](./0190-openapi-redocly-bundle-ci.md) (**BU-1**)
- **Spectral** CI lint — [ADR-0192](./0192-openapi-spectral-ci.md) (**BU-2**)
- Frontend **TypeScript** type generation from OpenAPI
- **Bundling/validation** workflow (single merged artifact for reviewers/CI)
- Root index filename; `servers` / `info` duplication vs single root OpenAPI shell
- Health endpoints — [`docs/api/v1/meta.yaml`](../api/v1/meta.yaml) — [ADR-0104](./0104-health-openapi-meta-module.md)
- Shared `Problem` schema — [ADR-0122](./0122-problem-json-schema.md); `/problems/*` registry — [ADR-0181](./0181-problem-type-openapi-registry-file.md) (`docs/api/v1/problems.yaml`)
- Stripe webhook spec — [`docs/api/webhooks/stripe.md`](../api/webhooks/stripe.md) — [ADR-0108](./0108-stripe-webhook-markdown-spec.md)
- CSRF token endpoint module (Identity vs shared)
- `operationId` naming — [ADR-0088](./0088-openapi-operation-id-naming.md)

**Trade-offs:**

| Topic | Implication |
| --- | --- |
| Per-context files | Parallel review; matches ADR-0050 mental model |
| Contract-first | Slower start; clearer T-API traceability |
| Empty/minimal modules | Honest about internal-only contexts |
| No webhook in v1 bundle | Matches route split; needs separate doc |