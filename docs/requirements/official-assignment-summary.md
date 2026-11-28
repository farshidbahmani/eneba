# Official assignment summary (Eneba Intern Assignment 2027)

**Source:** [`docs/assignment/official-assignment.pdf`](../assignment/official-assignment.pdf)  
**Extracted:** 2026-11-25  
**Baseline locked:** 2026-11-25 (author confirmation)  
**Status:** Official product requirements and traceability IDs are **LOCKED**. Product scope details marked **OPEN** remain in discovery.

This document is the **traceability baseline** for the assignment. **Confirmed technology choices** (team decision, not in the PDF) are in [ADR-0001](../adr/0001-confirmed-technology-stack.md). **Detailed acceptance criteria** live in [`acceptance-criteria.md`](acceptance-criteria.md) (ADR-0084); this file does not duplicate them. Feature-level **planned implementation** stays **OPEN** until Phase 1–2 discovery.

---

## 1. Mandatory features (product)

| ID | Requirement (from official text) | Notes |
| --- | --- | --- |
| **F-STORE** | **Store:** catalog where visitors browse every product; narrow with filters (e.g. platform, region, price); change sort order; search by name | Examples of filters are illustrative, not an exhaustive list in the PDF |
| **F-HOME** | **Homepage:** landing built from multiple blocks (e.g. banner, best sellers, deals); each block’s content from its own backend service or database; frontend displays only what it receives — nothing hardcoded in the frontend | Implies multiple backend-backed content sources |
| **F-SEARCH** | **Search:** by product name from anywhere in the app; tolerate typos and partial names where possible | Quality bar for search is subjective (“where it can”) |
| **F-PRODUCT** | **Product page:** single product details; offers from several sellers; buyer can compare and choose | Multi-seller model is explicit |
| **F-CHECKOUT** | **Checkout:** cart; pay; receive purchased digital key; payment simulated or payment provider test mode; no real money | Digital key delivery is explicit |
| **F-AUTH** | **Authentication:** visitors can register and sign in; checkout and order history only for signed-in users | Minimum protected areas named in PDF |
| **F-STYLE** | **Eneba styling:** look and feel like Eneba; colors, typography, spacing, components follow design reference | Subjective visual bar; reference is eneba.com per PDF |

---

## 2. Optional / non-mandatory (product)

The PDF does **not** list optional product features. The following are **not required** by the official text unless you choose scope that includes them:

| Topic | Official stance |
| --- | --- |
| Seller self-service, admin panels, reviews, promotions beyond homepage blocks | **Not mentioned** → out of official mandate unless justified for F-PRODUCT / F-HOME |
| Specific filter dimensions (platform, region, price) | **Examples only** — other filters may satisfy F-STORE |
| GraphQL vs REST, PHP vs Go | **Choice** — see technical table |
| Taxes, refunds, email verification, seller onboarding | **Not mentioned** |

**Scope guidance (mandatory as process, not as features):** You decide architecture, data model, and feature depth; “a few features done extensively beat many fitting minimal requirements.”

---

## 3. Technical requirements and restrictions (official only)

| ID | Requirement | Mandatory? |
| --- | --- | --- |
| **T-FE-REACT** | React for frontend | Yes |
| **T-FE-TS** | TypeScript preferred | Preference, not stated as hard requirement |
| **T-BE-LANG** | Backend in PHP **or** Go | Yes (one of) |
| **T-API** | REST **or** GraphQL | Yes (one of) |
| **T-DB** | Any database; you decide data needed | Yes (choice of engine) |
| **T-ARCH** | Architecture, data model, scope — yours to decide | Constraint is freedom, not a prescribed stack |
| **T-NOMONEY** | No real money (with F-CHECKOUT) | Yes |
| **T-AI** | AI / agentic coding strongly encouraged; must submit full conversation log (or link if non-agentic) | Process + deliverable |
| **T-EXPLAIN** | Must be able to explain your code | Evaluation expectation |

### Confirmed stack (team — locked, not reopening)

| Layer | Choice |
| --- | --- |
| Backend | PHP 8.4+, Symfony |
| Frontend | React, TypeScript, Vite |
| API | REST |
| Database | PostgreSQL |
| Payment | Simulated **or** provider **test mode** only |

Recorded in [ADR-0001](../adr/0001-confirmed-technology-stack.md).

**Still discovery (not locked):** Symfony module layout, CQRS, Messenger, Docker, hosting vendor, Stripe vs custom simulator, etc.

---

## 4. Submission deliverables (mandatory — “no evaluation without the following”)

| ID | Deliverable |
| --- | --- |
| **D-GH** | GitHub link(s) to the project |
| **D-DEPLOY** | Public URL on a free-tier host (e.g. Render or Vercel named as examples) |
| **D-AI-LOG** | Full agent chat history (prompts and responses) in Markdown **or** a link to the AI chat |
| **D-REG-EMAIL** | Reply to registration email with results as described | Stated on page 1 |

---

## 5. Evaluation criteria (explicit and implied)

| ID | Criterion | Source |
| --- | --- | --- |
| **E-DELIVERABLES** | Submission incomplete → no evaluation | “no evaluation without the following” |
| **E-AI-USAGE** | Reviewers want to see how you use AI | AI encouragement + log deliverable |
| **E-EXPLAIN** | Can explain your code | Explicit |
| **E-SCOPE-JUSTIFY** | You justify chosen scope; vague spec is intentional | Explicit |
| **E-DEPTH** | Depth on fewer features preferred over shallow breadth | “few features done extensively…” |
| **E-MATCH-ENEBA** | Product and styling align with Eneba / eneba.com | Intro + F-STYLE |
| **E-FUNCTIONAL** | Implied: listed product areas work in deployed app | Features + public URL |

The PDF does **not** specify numeric weights, test coverage thresholds, or required test types.

---

## 6. Deadline and time constraints

| Item | Detail |
| --- | --- |
| **Deadline** | Complete within **7 days** after receiving the assignment |
| **Submission channel** | Reply to registration email |
| **Clock start** | **OPEN** — not blocking discovery |

---

## 7. Traceability matrix

**Legend — planned implementation:** `OPEN` for product/scope until discovery; stack rows reference ADR-0001 where applicable.  
**Legend — verification:** How we will demonstrate compliance.

| Req ID | Classification | Planned implementation | Verification method |
| --- | --- | --- | --- |
| F-STORE | Mandatory feature | OPEN | Manual + E2E: browse full catalog; apply ≥1 filter; change sort; search by name on store |
| F-HOME | Mandatory feature | OPEN | Manual + E2E: homepage shows multiple block types; verify block data changes when backend data changes; inspect that block content is not hardcoded in frontend source |
| F-SEARCH | Mandatory feature | OPEN | Manual + E2E: search accessible from multiple routes; name search; cases with typo/partial string (document expected behavior per chosen approach) |
| F-PRODUCT | Mandatory feature | OPEN | Manual + E2E: product detail page; ≥2 seller offers on same product; user can select an offer |
| F-CHECKOUT | Mandatory feature | OPEN | Manual + E2E: add to cart; complete payment (simulated or provider test mode); signed-in user receives digital key; confirm no real charges |
| F-AUTH | Mandatory feature | OPEN | Manual + E2E: register + login; guest blocked from checkout and order history; signed-in access works |
| F-STYLE | Mandatory feature | OPEN | Manual review against eneba.com reference; responsive spot-check; reviewer checklist (colors, type, spacing, components) |
| T-FE-REACT | Technical | ADR-0001 (React) | Repo inspection: frontend is React; deployed app loads React UI |
| T-FE-TS | Technical | ADR-0001 (TypeScript) | Repo inspection: TypeScript in frontend |
| T-BE-LANG | Technical | ADR-0001 (PHP 8.4+, Symfony) | Repo inspection: Symfony PHP backend |
| T-API | Technical | ADR-0001 (REST) | API contract review: REST endpoints |
| T-DB | Technical | ADR-0001 (PostgreSQL) | Deployment/config + migrations for PostgreSQL |
| T-NOMONEY | Technical / product | ADR-0007 (Stripe Test Mode) | Test keys only; no live mode; smoke checkout on deployed URL |
| T-ARCH | Guidance | OPEN | Architecture doc + README justify scope and structure |
| T-AI | Process + deliverable | Partially met | `ai-logs/` per project rules + `D-AI-LOG` in submission |
| T-EXPLAIN | Evaluation | OPEN | You can walk through code paths in demo/review |
| D-GH | Deliverable | OPEN | Submit working GitHub URL; repository accessible to reviewers |
| D-DEPLOY | Deliverable | OPEN | Submit public URL; smoke test all mandatory flows in production/staging |
| D-AI-LOG | Deliverable | In progress | Export full Cursor/agent transcripts per `.agents/rules/project.mdc` |
| D-REG-EMAIL | Deliverable | OPEN | Email sent with links per instructions |
| E-DELIVERABLES | Evaluation gate | OPEN | Checklist before send |
| E-AI-USAGE | Evaluation | OPEN | Log quality + README note on how AI was used |
| E-EXPLAIN | Evaluation | OPEN | Dry-run explanation of cart, auth, checkout, multi-seller |
| E-SCOPE-JUSTIFY | Evaluation | OPEN | README or docs: scope in vs out + why |
| E-DEPTH | Evaluation | OPEN | Align implementation effort with chosen depth (few areas polished) |
| E-MATCH-ENEBA | Evaluation | OPEN | Side-by-side UX comparison samples |
| E-FUNCTIONAL | Evaluation (implied) | OPEN | Traceability tests all pass on deployed URL |

---

## 8. Assumptions and OPEN items (not decided)

| Item | Status |
| --- | --- |
| Start date of 7-day window | **OPEN** (not blocking) |
| Order history shape | **CONFIRMED** — list summary + detail with keys ([ADR-0006](../adr/0006-order-history-and-key-access.md)) |
| Homepage blocks | **CONFIRMED** — four blocks, per-block API ([ADR-0010](../adr/0010-homepage-blocks.md)) |
| Store filters / sort | **CONFIRMED** [ADR-0011](../adr/0011-store-filters-and-sorting.md) |
| Global search behavior | **CONFIRMED** [ADR-0012](../adr/0012-product-search-pg-trgm.md) |
| Demo seed volumes | **CONFIRMED** [ADR-0016](../adr/0016-seed-volume-and-demo-fixtures.md) |
| Catalog sourcing | **CONFIRMED** — seed/fixtures only; no seller/admin UI ([ADR-0002](../adr/0002-catalog-via-seed-data.md)) |
| Inventory concurrency depth | **CONFIRMED** focus area (implementation **OPEN**) |
| Seller/admin UI | **OUT** of assignment scope |
| Host choice (Render vs Vercel vs other free tier) | **OPEN** (examples only) |

---

## 9. Author confirmation (2026-11-25)

| # | Topic | Result |
| --- | --- | --- |
| 1 | Mandatory features | Confirmed complete and correct |
| 2 | Optional vs PDF | Confirmed: not in PDF = optional unless we add scope |
| 3 | Technology | Confirmed stack → ADR-0001; not reopening |
| 4 | Deliverables & evaluation | Confirmed accurate |
| 5 | Deadline | Acknowledged; start date stays OPEN, non-blocking |
| 6 | Traceability & verification | Confirmed acceptable |

**Phase 1 product discovery** proceeds from this baseline. No implementation until discovery milestones are approved.