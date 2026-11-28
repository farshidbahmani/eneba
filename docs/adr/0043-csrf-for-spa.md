# CSRF protection for SPA (session-backed)

**Status:** accepted (2026-11-25)  
**Phase:** 3 NFR (security)

**Context:** Stateful sessions ADR-0040; guest cart mutations ADR-0041.

**Decision:**

- **`GET /api/csrf-token`** returns CSRF token for **authenticated or anonymous** sessions.
- Validate using Symfony **CSRF** mechanism bound to **server-side session**.
- **No** JavaScript-readable CSRF cookie; session cookie remains **HttpOnly**, **Secure**, **SameSite=Lax**.
- React sends token in a **dedicated request header** on **POST, PUT, PATCH, DELETE**.
- Symfony validates token against current session before processing mutations.
- Missing/invalid token → **HTTP 403** (clear response body **OPEN**).

**Decision — exemptions:**

- **Stripe webhooks** and other defined **server-to-server** routes are **CSRF-exempt**.
- Exempt routes must use **their own** auth (Stripe **signature verification** with webhook signing secret — mandatory).

**OPEN:**

- Exact header name
- Token rotation policy
- `/api/csrf-token` response schema
- Which routes are CSRF-exempt beyond Stripe (healthchecks **OPEN**)

**Trade-offs:**

| Topic | Implication |
| --- | --- |
| Extra GET | SPA bootstrap or before first mutation |
| Anonymous CSRF | Guest cart add/update protected |
| 403 vs 419 | Symfony default behavior |