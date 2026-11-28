# Identity OpenAPI module scope

**Status:** accepted (2026-11-25)  
**Phase:** 6 Specifications

**Context:** Auth routes ADR-0103; CSRF ADR-0043; meta health ADR-0104; modular OpenAPI ADR-0083.

**Decision — pattern:** **Id-Y** — **`docs/api/v1/identity.yaml`** is the **sole** v1 module for all **six** approved Identity HTTP operations.

---

## Included in `identity.yaml`

| Method | Path |
| --- | --- |
| **POST** | `/api/v1/auth/register` |
| **POST** | `/api/v1/auth/login` |
| **POST** | `/api/v1/auth/logout` |
| **POST** | `/api/v1/auth/password-reset/request` |
| **POST** | `/api/v1/auth/password-reset/confirm` |
| **GET** | `/api/v1/csrf-token` |

## Rules

- **CSRF** stays in **Identity** (session + CSRF lifecycle — ADR-0043).
- **`meta.yaml`** remains for **infrastructure** only (e.g. health — ADR-0104).
- **`GET /api/v1/auth/me`** — **not** in MVP until **separately approved** (ADR-0103).
- **Do not** relocate any of the six operations to another OpenAPI module.

**Pass 2 contract:** [ADR-0193](./0193-openapi-pass2-identity-authoring.md).

**Related:** [ADR-0103](./0103-identity-auth-routes.md).