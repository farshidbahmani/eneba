# Phase 6 specification discovery complete

**Status:** accepted (2026-11-26)  
**Phase:** 6 Specifications

**Context:** Product requirements Phase 6 grill; passes ADR-0189–0196; acceptance batches ADR-0183–0198; tooling ADR-0190–0192.

**Decision — pattern:** **AE-9** — **close** interactive Phase 6 **spec discovery**. Further work is **implementation**, optional **AC-059+**, and **explicit** ADR decisions — not open-ended discovery.

---

## Frozen (MVP specification baseline)

| Artifact | Scope |
| --- | --- |
| **`SC-001`–`SC-122`** | [`product-requirements.md`](../requirements/product-requirements.md) |
| **ADR-0083–0198** | Contract, AC batches, OpenAPI passes, Spectral CI |
| **`AC-001`–`AC-058`** | [`acceptance-criteria.md`](../requirements/acceptance-criteria.md) |
| **OpenAPI modules** | `_components.yaml`, `discovery`, `identity`, `order`, `payment`, `meta`; stubs `catalog`, `inventory`; bundle + Spectral CI |
| **Problem registry** | `docs/api/v1/problems.yaml` (extend when **new** types are ADR-approved) |

## Out of discovery (unchanged **OPEN**)

- **F-STYLE** and **cross-cutting** `AC-###` (per acceptance doc).
- **Health** optional **`AC-059+`** (contract exists — ADR-0196).
- **E2E Gherkin** journeys (pay, webhook fulfillment, key reveal) — implementation + tests.
- All **pre-existing** Phase 2–5 **OPEN** rows in product requirements and ADRs (rate limits, CSP, cart merge mechanics, PI **409** `type`, etc.).

## Rules

- **Do not** add public HTTP operations without **SC/ADR** decision.
- Implementation PRs **MUST** align with authored OpenAPI and linked **`AC-###`** where they exist.
- Reopen Phase 6 discovery only by **explicit** product decision (new **SC-###** / ADR).

**Related:** [ADR-0083](./0083-modular-openapi-contract-first.md), [ADR-0084](./0084-acceptance-criteria-document.md), [ADR-0198](./0198-acceptance-criteria-checkout-batch.md).