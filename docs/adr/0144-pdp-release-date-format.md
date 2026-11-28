# PDP `releaseDate` wire format

**Status:** accepted (2026-11-25)  
**Phase:** 6 Specifications

**Context:** PDP metadata ADR-0124; product detail ADR-0018; UTC policy ADR-0078.

**Decision — pattern:** **RD-1** — **ISO 8601 calendar date** only.

---

## Field

**`releaseDate`** on PDP **product** metadata (ADR-0124):

| Rule | Value |
| --- | --- |
| **Format** | `YYYY-MM-DD` (OpenAPI **`format: date`**) |
| **Semantics** | Calendar **release date** for display — **not** a time-of-day or timezone instant |
| **Required** | Yes on PDP product object (ADR-0124) |

## Distinction from ADR-0078

- **Order / session / log** timestamps use **UTC instants** (`…T…Z`).
- **`releaseDate`** is a **date-only** string; **do not** append time or `Z` on the wire.

## Seed and validation

- Catalog fixtures provide valid `YYYY-MM-DD` values.
- API layer rejects malformed dates per request/response validation (**OPEN** Problem `type` if shared with other PDP validation).

**Related:** [ADR-0124](./0124-pdp-product-metadata-fields.md), [ADR-0078](./0078-utc-timezone.md).