# Rate limiting scope (MVP)

**Status:** accepted (2026-11-25)  
**Phase:** 3 NFR (security)

**Decision — scoped limits (in addition to global fallback):**

| ID | Surface | MVP | Notes |
| --- | --- | --- | --- |
| R1 | Auth (register, login, password-reset request) | **IN** — strict | Brute-force / credential stuffing |
| R2 | Checkout (`checkout/review`, `POST /orders`) | **IN** — per **buyer** | |
| R3 | Order detail (incl. key retrieval) | **IN** — strict per **buyer** | IP safeguard where appropriate |
| R4 | Stripe webhook | **IN** — burst-friendly | **Mandatory** signature verification; do **not** rely on IP allowlist alone |
| R5 | Public catalog, search, homepage | **No** dedicated strict bucket | Covered by **R6** generous fallback only |
| R6 | Global API fallback | **IN** — moderate **per IP** | Public endpoints not unprotected |

**Decision — principles:**

- Sensitive endpoints have **dedicated** limits **plus** global fallback.
- Order detail: enforce per **authenticated buyer**; IP layer optional extra.
- Rate limits **do not replace** authentication, authorization, or Stripe webhook signature verification.

**OPEN:**

- Numeric limits, time windows
- Numeric implementation on Redis (**backing store:** Redis per ADR-0071; limits/windows still OPEN)
- Multi-instance behavior beyond single VPS MVP
- HTTP **429** body/schema
- Symfony rate limiter config details

**Trade-offs:**

| Topic | Implication |
| --- | --- |
| Redis preferred in user stack | **OPEN** for distributed deploy |
| Webhook burst | Allow short spikes; still verify signature |
| Catalog | Read-heavy; global cap reduces abuse |