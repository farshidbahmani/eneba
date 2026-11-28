# Global search `q` validation (`GET /search/products`)

**Status:** accepted (2026-11-25)  
**Phase:** 6 Specifications

**Context:** Search params ADR-0118; search route ADR-0099; pg_trgm ADR-0012; listing validation ADR-0132; Problem Details ADR-0055, ADR-0122; validation split ADR-0057.

**Decision — pattern:** **SQ-1** — blank **`q`** is a **validation error** → **HTTP 422**.

---

## Parameter

**`q`** is **required** on **`GET /api/v1/search/products`**.

## Normalization

- **Trim** leading and trailing **whitespace** before validation and before executing search.

## Reject (422)

Return **`application/problem+json`** (RFC 9457, ADR-0055) when:

- **`q`** is **missing**, or
- **`q`** is **empty** or **whitespace-only** **after** trim.

Map via Symfony Validator on the search **request DTO** (ADR-0057); use shared **`Problem`** schema (ADR-0122).

## Forbidden in MVP

- Execute search for blank input.
- Return **200** with an empty **`items`** array as a substitute for validation.
- Silently **redirect** or **fall back** to **`GET /products`** store listing semantics.

## Valid non-blank input

- Run existing **name-focused** search with PostgreSQL **`pg_trgm`** partial match and typo tolerance (ADR-0012) when length rules pass — [ADR-0134](./0134-search-query-minimum-length.md).

**Problem `type`:** **`/problems/discovery/invalid-query`** — [ADR-0139](./0139-validation-problem-type-registry.md).

**Related:** [ADR-0118](./0118-search-query-parameters.md), [ADR-0132](./0132-store-listing-query-validation.md), [ADR-0134](./0134-search-query-minimum-length.md).