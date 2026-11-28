# Acceptance criteria: F-AUTH batch

**Status:** accepted (2026-11-26)  
**Phase:** 6 Specifications

**Context:** Identity OpenAPI ADR-0193; Problem registry ADR-0181; citations ADR-0182; password ADR-0039; CSRF ADR-0043; **AE-10**.

**Decision — pattern:** **AE-10** (auth) — **`AC-040`…`AC-047`** cover **`F-AUTH`** on Identity **`operationId`s**.

---

## Batch 8 scope

| `AC-###` | Kind | Summary |
| --- | --- | --- |
| **AC-040** | success | **`identity_csrf_token_get`** → **200**, **`csrfToken`** present |
| **AC-041** | success | **`identity_auth_register`** → **201**, **`AuthBuyerResponse`** |
| **AC-042** | success | **`identity_auth_login`** → **200**, **`AuthBuyerResponse`** |
| **AC-043** | success | **`identity_auth_logout`** → **204** |
| **AC-044** | error | **`identity_auth_login`** invalid credentials → **401**, **`/problems/identity/auth-failed`** |
| **AC-045** | error | **`identity_auth_register`** missing CSRF → **403**, **`/problems/security/csrf-invalid`** |
| **AC-046** | error | **`identity_auth_register`** password under **12** chars → **422** **`ValidationProblem`** |
| **AC-047** | success | **`identity_password_reset_request`** valid email → **204** (enumeration-safe — ADR-0042) |

## Rules

- Mutations **MUST** send valid **`X-CSRF-Token`** (or configured header) except where testing CSRF failure (**AC-045**).
- **AC-046:** assert **`application/problem+json`**; field-level **`errors`** **MAY** be present (ADR-0163); no dedicated auth **`relativeType`** in registry.
- **`AC-048`** starts **F-CHECKOUT** — [ADR-0198](./0198-acceptance-criteria-checkout-batch.md).

**Related:** [ADR-0193](./0193-openapi-pass2-identity-authoring.md), [ADR-0182](./0182-acceptance-criteria-error-citations.md).