# API contract root index (`docs/api/README.md`)

**Status:** accepted (2026-11-25)  
**Phase:** 6 Specifications

**Context:** Modular OpenAPI ADR-0083; shared components ADR-0087.

**Decision — pattern:** **I1** — root index at **`docs/api/README.md`**.

---

## Minimum contents (required)

1. **Purpose and scope** of the API documentation.
2. Explicit statement: **modular OpenAPI documents** are the **authoritative, contract-first** source of truth for API behavior.
3. **Links** to all v1 context modules:
   - `docs/api/v1/identity.yaml`
   - `docs/api/v1/catalog.yaml`
   - `docs/api/v1/discovery.yaml`
   - `docs/api/v1/inventory.yaml`
   - `docs/api/v1/order.yaml`
   - `docs/api/v1/payment.yaml`
   - `docs/api/v1/meta.yaml` (health — ADR-0104)
4. Link to **`docs/api/v1/_components.yaml`**.
5. **Contract-first workflow:** API contract changes reviewed and updated in the relevant OpenAPI module in the **same PR** as implementation.
6. References to **[ADR-0083](./0083-modular-openapi-contract-first.md)** and **[ADR-0087](./0087-openapi-shared-components.md)**.
7. Clarify: this README is an **index and guide only** — **not** a place to define API **operations**.

**Decision — excluded from this ADR:**

- Bundler entrypoint **`openapi.root.yaml`** — [ADR-0190](./0190-openapi-redocly-bundle-ci.md).

**OPEN:**

- Separate documentation path for **Stripe webhook** (ADR-0061) — not listed in README until decided
- `docs/api/v1/README.md` vs single root index (rejected I2; no v1 duplicate unless added later)
- Spectral lint from README — **OPEN**

**Related:** [ADR-0083](./0083-modular-openapi-contract-first.md), [ADR-0088](./0088-openapi-operation-id-naming.md).