# Problem `instance` URI

**Status:** accepted (2026-11-25)  
**Phase:** 6 Specifications

**Context:** Problem schema ADR-0122; `type` resolution ADR-0086, ADR-0179; RFC 9457 ADR-0055.

**Decision — pattern:** **PI-1** — set **`instance`** to the **absolute URI of the failing HTTP request** (path + query).

---

## Runtime value

When the API returns **`application/problem+json`** for an HTTP-triggered error:

| Part | Rule |
| --- | --- |
| **Scheme + authority** | From **`CANONICAL_APP_URL`** (ADR-0179) — **not** from untrusted client **`Host`** |
| **Path** | Request path (e.g. `/api/v1/products`) |
| **Query** | Include when present (full query string, order preserved) |
| **Fragment** | **Omit** (not sent to server) |

**Example:** `https://shop.example.com/api/v1/search/products?q=zelda&limit=24`

## Rules

- **Populate `instance`** on MVP Problem responses tied to a concrete HTTP request (validation, not-found, checkout conflicts, etc.).
- **Do not** use stable resource ids alone as `instance` (e.g. bare order UUID without path) — **PI-3** rejected.
- Webhook or non-HTTP error paths **OPEN** at implementation (may omit `instance` or use operation-specific URIs).

**OpenAPI:** **`instance`** remains **optional** on shared **`Problem`** (ADR-0122); examples **MAY** show a placeholder request URL using **`https://api.example.test`**.

**Related:** [ADR-0122](./0122-problem-json-schema.md), [ADR-0086](./0086-problem-details-type-uris.md), [ADR-0179](./0179-canonical-app-url.md).