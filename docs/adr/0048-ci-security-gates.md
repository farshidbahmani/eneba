# CI security gates (MVP)

**Status:** accepted (2026-11-25)  
**Phase:** 3 NFR (security)

**Decision — blocking on every PR:**

| ID | Check | Merge |
| --- | --- | --- |
| S1 | `composer audit` | **Block** on failure |
| S2 | `npm audit` | **Block** on failure |
| S3 | Gitleaks (or equivalent) secret scan | **Block** on failure |
| S4 | PHPUnit (incl. auth, authorization, IDOR per ADR-0044) | **Block** on failure |

**Decision — advisory:**

| ID | Check | Merge |
| --- | --- | --- |
| S5 | OWASP ZAP Baseline | **Advisory** on PR; optional **nightly** |

**Decision — principles:**

- Failed **blocking** check → **prevent merge**.
- Checks run in **CI automatically** (not manual-only).
- **Do not** make ZAP **blocking** until rules tuned (avoid false-positive churn).
- **Dependabot** alone is **not** a substitute for S1–S4.

**OPEN:**

- Audit **severity** thresholds and exception process
- Trivy image scan
- ZAP rule tuning milestones

**Related:** Full CI matrix (Compose-backed PHPUnit, frontend lint/typecheck/build) — [ADR-0067](./0067-ci-github-actions-compose.md). E2E and static-analysis gates remain **OPEN** there.