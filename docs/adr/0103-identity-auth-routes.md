# Identity and auth HTTP routes

**Status:** accepted (2026-11-25)  
**Phase:** 6 Specifications

**Context:** Session auth ADR-0040; CSRF ADR-0043; password reset ADR-0042; URL ADR-0093; guest cart ADR-0041.

**Decision — pattern:** **I-A** — **`/auth`** routes; **CSRF** at API v1 root.

---

## Routes

| Method | Path |
| --- | --- |
| **POST** | `/api/v1/auth/register` |
| **POST** | `/api/v1/auth/login` |
| **POST** | `/api/v1/auth/logout` |
| **POST** | `/api/v1/auth/password-reset/request` |
| **POST** | `/api/v1/auth/password-reset/confirm` |
| **GET** | `/api/v1/csrf-token` |

**Constraints:**

- **Stateful Symfony session** authentication only — **no JWT** endpoints (ADR-0040).
- **CSRF** at **`/api/v1/csrf-token`** (ADR-0043).
- CSRF endpoint **MUST** work for **anonymous** and **authenticated** sessions.
- **CSRF header** required on state-changing requests, including **guest cart** mutations (ADR-0043).
- **No** `/identity` URL prefix.

**Suggested `operationId`s (non-binding):**

- `identity_auth_register`
- `identity_auth_login`
- `identity_auth_logout`
- `identity_passwordReset_request`
- `identity_passwordReset_confirm`
- `identity_csrfToken_get` (metadata placement **OPEN** vs `identity_` prefix)

**OPEN:**

- **`GET /api/v1/auth/me`** — current authenticated buyer profile (MVP scope)
- Response bodies (minimal user fields after login)
- Rate limits on auth endpoints (ADR-0037 numbers **OPEN**)
- Webhook exemption from CSRF unchanged (ADR-0061)

**OpenAPI module:** [ADR-0113](./0113-identity-openapi-module-scope.md).

**Related:** [ADR-0043](./0043-csrf-for-spa.md), [ADR-0013](./0013-buyer-authentication-mvp.md).