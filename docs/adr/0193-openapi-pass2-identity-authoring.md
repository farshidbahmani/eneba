# OpenAPI pass 2 — Identity module

**Status:** accepted (2026-11-26)  
**Phase:** 6 Specifications

**Context:** Authoring order ADR-0090; module scope ADR-0113; auth routes ADR-0103; pass 1 ADR-0189; bundling ADR-0190; Spectral ADR-0192.

**Decision — pattern:** **AE-6b** — author **`docs/api/v1/identity.yaml`** and extend shared components for **all six** Identity operations.

---

## Artifacts

| Path | Role |
| --- | --- |
| [`docs/api/v1/identity.yaml`](../api/v1/identity.yaml) | Six operations per **Id-Y** (ADR-0113) |
| [`docs/api/v1/_components.yaml`](../api/v1/_components.yaml) | Auth request/response + CSRF + Identity Problem responses |
| [`docs/api/v1/problems.yaml`](../api/v1/problems.yaml) | **`/problems/security/csrf-invalid`**, **`/problems/identity/auth-failed`** |
| [`docs/api/openapi.root.yaml`](../api/openapi.root.yaml) | Composition **`$ref`s** for Identity paths |

## `operationId`s (O1 — ADR-0088)

| `operationId` | Route |
| --- | --- |
| `identity_auth_register` | `POST /api/v1/auth/register` |
| `identity_auth_login` | `POST /api/v1/auth/login` |
| `identity_auth_logout` | `POST /api/v1/auth/logout` |
| `identity_password_reset_request` | `POST /api/v1/auth/password-reset/request` |
| `identity_password_reset_confirm` | `POST /api/v1/auth/password-reset/confirm` |
| `identity_csrf_token_get` | `GET /api/v1/csrf-token` |

## Contract rules

- **Session** auth only; responses set session cookie — **no** JWT body (ADR-0040).
- **POST** auth mutations require **`CsrfHeader`** parameter (placeholder **`X-CSRF-Token`** — ADR-0043 header name still **OPEN**).
- **Register** → **201** + **`AuthBuyerResponse`**; **login** → **200** + same shape.
- **Logout** / reset **confirm** / reset **request** → **204** when successful.
- Reset **request** → **204** for valid payload regardless of email existence (ADR-0042).
- **Login** failure → **401** `ProblemAuthFailed` (generic message — ADR-0039).
- **`GET /api/v1/auth/me`** — **not** authored (ADR-0103).

## Next pass (unchanged OPEN)

- **Order** module (cart, checkout, orders) per ADR-0090.
- **F-AUTH** **`AC-040+`** batch (separate AE decision).
- Duplicate-email register **Problem** `type` — **OPEN**.

**Related:** [ADR-0113](./0113-identity-openapi-module-scope.md), [ADR-0189](./0189-openapi-pass1-discovery-authoring.md), [ADR-0103](./0103-identity-auth-routes.md), [ADR-0043](./0043-csrf-for-spa.md).