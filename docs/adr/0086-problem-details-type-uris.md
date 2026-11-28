# Problem Details `type` URI convention

**Status:** accepted (2026-11-25)  
**Phase:** 6 Specifications

**Context:** RFC 9457 format ADR-0055; canonical public origin ADR-0068/0082; modular OpenAPI ADR-0083.

**Decision — pattern:** **P3** — **relative type paths** in the **API contract**; **absolute HTTPS URIs** in **runtime** responses.

---

## Contract (OpenAPI + acceptance criteria)

- Define **stable, descriptive** relative paths, e.g. **`/problems/cart/quantity-exceeded`**.
- Use the **same relative path** in:
  - **`docs/api/v1/problems.yaml`** registry (**PR-4** — [ADR-0181](./0181-problem-type-openapi-registry-file.md))
  - OpenAPI **response** definitions and **examples** (via **`$ref`** to registry entries)
  - acceptance-criteria **references** (when cited)
- **`type` identifiers** remain **stable** when **`title`** or **`detail`** text changes.

## Runtime (Symfony responses)

- **Do not** return relative `type` values in actual **`application/problem+json`** bodies.
- **Resolve** each path to an **absolute URI** using **`CANONICAL_APP_URL`** — [ADR-0179](./0179-canonical-app-url.md) (**PO-1**).
- **Do not** derive absolute `type` from an arbitrary **client-supplied `Host`** header.

**Validation route families (partial registry):** [ADR-0139](./0139-validation-problem-type-registry.md).

**`instance`:** request URL (path + query) with **`CANONICAL_APP_URL`** authority — [ADR-0180](./0180-problem-instance-uri.md) (**PI-1**).

**Registry file:** [ADR-0181](./0181-problem-type-openapi-registry-file.md) — **`docs/api/v1/problems.yaml`**.

**Related:** [ADR-0055](./0055-api-problem-details.md), [ADR-0083](./0083-modular-openapi-contract-first.md), [ADR-0180](./0180-problem-instance-uri.md), [ADR-0181](./0181-problem-type-openapi-registry-file.md).

**Acceptance criteria:** error rows cite **`operationId`**, status, relative **`type`** — [ADR-0182](./0182-acceptance-criteria-error-citations.md) (**AC-1**).

**Trade-offs:**

| Topic | Implication |
| --- | --- |
| Relative in spec | No deploy domain needed to author OpenAPI |
| Absolute at runtime | RFC 9457-compliant responses |
| Canonical origin | **`CANONICAL_APP_URL`** — ADR-0179; prod HTTPS; dev may use `http://localhost` |
| Stable path | Safe to evolve copy without breaking clients parsing `type` |