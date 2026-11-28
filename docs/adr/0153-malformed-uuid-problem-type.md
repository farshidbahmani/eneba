# Malformed UUID Problem `type`

**Status:** accepted (2026-11-25)  
**Phase:** 6 Specifications

**Context:** Public ids ADR-0107; Problem registry ADR-0139; Problem convention ADR-0086.

**Decision — pattern:** **UV-1** — one global validation **`type`** for **malformed** UUIDs.

---

## Registry entry

| Relative `type` | HTTP | Use when |
| --- | ---: | --- |
| **`/problems/validation/invalid-uuid`** | **422** | Any public API **path**, **query**, or **body** field that must be **UUID v4** (ADR-0107) but is **syntactically invalid** (wrong shape, not RFC 4122 v4, etc.) |

Applies across modules (Discovery, Order, Payment, Identity, …) — **not** route-family-specific.

## Distinction

| Case | Typical status |
| --- | ---: |
| **Malformed** UUID string | **422** — **`/problems/validation/invalid-uuid`** |
| **Well-formed** id, resource missing or cross-owner (where applicable) | **404** per authorization/missing rules (e.g. ADR-0044) — **not** this type |

## Contract and runtime

- Document in **OpenAPI** where UUID params are validated (ADR-0086).
- Resolve to **absolute HTTPS** `type` at runtime via canonical origin.
- Optional **`errors`** extension for param name (ADR-0057).

**Related:** [ADR-0107](./0107-public-api-uuid-v4-ids.md), [ADR-0166](./0166-uuid-v4-openapi-schema.md), [ADR-0139](./0139-validation-problem-type-registry.md).