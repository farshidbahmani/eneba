# Acceptance criteria: storefront layout batch (F-HOME / F-STYLE)

**Status:** accepted (2026-11-26)  
**Phase:** 6 Specifications (**AE-11**)

**Context:** [ADR-0200](./0200-storefront-content-database-driven.md) **SF-1**; retires **AC-030–034** from [ADR-0188](./0188-acceptance-criteria-homepage-behavior-batch.md).

**Decision — pattern:** **AE-11** — **`AC-059`…`AC-068`** document database-driven storefront shell + homepage **`sections[]`**.

---

## Retired (do not test)

| `AC-###` | Former rule | Superseded by |
| --- | --- | --- |
| **AC-030** | HE-3 four fixed top-level keys | **AC-062** |
| **AC-031** | HE-3 `bestSellers`/`deals` always `[]` | **AC-067** (`product_rail` + `hideWhenEmpty`) |
| **AC-032** | HE-3 `banner: null` | **AC-066** |
| **AC-033** | HO-1 deals ≤ 12 | **AC-064** |
| **AC-034** | HL-3 five frozen shortcuts | **AC-065** |

## Batch scope

| `AC-###` | Behavior |
| --- | --- |
| **AC-059** | Shell **200** + seeded **`navigation`** |
| **AC-060** | Nested **`children`**; **`linkKind`** per seed |
| **AC-061** | Footer columns + ordered links from seed |
| **AC-062** | Homepage **`sections`** order |
| **AC-063** | Hidden sections omitted |
| **AC-064** | **`product_rail`** by **`collectionSlug`** (best-sellers / deals / featured) |
| **AC-065** | **`category_shortcuts`** from DB |
| **AC-066** | **Banner** carousel slides; omit section when no visible slides |
| **AC-067** | **`hideWhenEmpty`** (default **true** for rails) |
| **AC-068** | React **no** hardcoded storefront business content |

**Next free id:** **AC-069** (F-STYLE E2E / cross-cutting **OPEN**).

**Related:** [ADR-0200](./0200-storefront-content-database-driven.md), [ADR-0188](./0188-acceptance-criteria-homepage-behavior-batch.md).