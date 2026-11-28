# Product search (PostgreSQL pg_trgm)

**Status:** accepted (2026-11-25)

**Context:** F-SEARCH requires name search from anywhere in the app, partial names, and typo tolerance. F-STORE listing already defines `listingPriceCents` (ADR-0011).

**Decision:**

- **PostgreSQL `pg_trgm`** for product name search (MVP).
- **No** dedicated search engine in MVP.
- **Case-insensitive** matching.
- **Partial** product names supported.
- **Typo tolerance** via trigram **similarity** with a **configurable threshold** (tune in implementation; test against fixed examples below).
- Results **ranked by relevance** (similarity score); tie-break **`productId` asc** — [ADR-0154](./0154-search-results-ordering.md).
- Search results use the **same product-card API shape** as the store listing, including **`listingPriceCents`** (ADR-0011).

**Acceptance examples (must pass in automated tests):**

| Canonical title | Query |
| --- | --- |
| Cyberpunk 2077 | `cyberpunk` |
| Cyberpunk 2077 | `cybrpunk` |
| Elden Ring | `eldenn ring` |
| Hogwarts Legacy | `hogwart legacy` |
| Red Dead Redemption 2 | `redemtion` |

**Testing requirements:**

- Partial matches
- Intentional typos (table above)
- Case insensitivity
- Relevance ranking (stronger match ranks above weaker for same query set)
- Empty / no-result queries

**OPEN (Phase 2):**

- Exact similarity threshold value and GIN/gist index strategy
- Minimum query length — **QL-2** min 2 chars: [ADR-0134](./0134-search-query-minimum-length.md)
- Rate limiting, search vs store filter combination
- Global search UI vs store-scoped API (same endpoint with query param **recommended**)

**Trade-offs:**

| Topic | Implication |
| --- | --- |
| pg_trgm extension | Must be enabled in PostgreSQL migrations; CI DB same extension |
| Performance | Acceptable for assignment catalog size; indexes in Phase 2 |
| “Redemption” → `redemtion` | Validates typo path; may need threshold calibration |
| Consistency | Single card DTO for store, search, and related surfaces reduces drift |