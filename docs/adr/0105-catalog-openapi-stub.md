# Catalog OpenAPI module (stub, no public HTTP)

**Status:** accepted (2026-11-25)  
**Phase:** 6 Specifications

**Context:** Seed-only catalog ADR-0002; Catalog vs Discovery CQRS ADR-0050, ADR-0052; modular OpenAPI ADR-0083.

**Decision — pattern:** **C-A** — **`docs/api/v1/catalog.yaml`** is a **documentation stub only**.

---

## Requirements

- Module **MUST** state explicitly: **Catalog exposes no public HTTP endpoints in the MVP**.
- **Catalog** remains canonical owner of **Product** and **Offer** **writes** (application commands).
- **Buyer-facing reads** — listings, search, filters, sort, homepage, PDP — are exposed **only** through **Discovery** HTTP (ADR-0058, ADR-0098, ADR-0099, ADR-0100).
- **Do not** duplicate Discovery read schemas or operations in Catalog.
- **Do not** document public **seed/reload** or other **operational** routes in MVP OpenAPI (ADR-0002, ADR-0070).
- Catalog commands stay **internal** to the modular monolith (Messenger/application ports).

**OPEN:**

- Future **administrative** API route prefixes (if any)

**Related:** [ADR-0002](./0002-catalog-via-seed-data.md), [ADR-0050](./0050-bounded-contexts.md).