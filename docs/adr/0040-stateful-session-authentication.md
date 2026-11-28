# Stateful session authentication (same-origin)

**Status:** accepted (2026-11-25)  
**Phase:** 3 NFR (security) / architecture boundary

**Context:** React/Vite + Symfony REST (ADR-0001). Password policies ADR-0038/0039. **No JWT** in MVP.

**Decision — deployment:**

- **Same-origin YES**
- Frontend: `https://shop.example.com`
- API: `https://shop.example.com/api`
- Stripe return URLs → same-origin frontend.
- Payment outcomes **only** via verified server webhooks (ADR-0007, ADR-0033), **not** browser redirect alone.

**Decision — authentication:**

- Symfony Security **stateful server-side sessions**.
- Cookie: session id only; **`HttpOnly`**, **`Secure`**, **`SameSite=Lax`**.
- **Never** session id in JavaScript, localStorage, or JWT access/refresh tokens.
- **CSRF** required on all **state-changing** API methods (POST, PUT, PATCH, DELETE).
- **Regenerate session id** after successful authentication (fixation mitigation).
- **Logout** invalidates server session and expires session cookie.

**CSRF:** ADR-0043.

**Session store (production):** Redis — [ADR-0071](./0071-redis-sessions-and-app-cache.md).

**OPEN:**
- Session idle + absolute timeout: ADR-0049
- Symfony Voters / authorization detail
- CORS (minimal if same-origin only)

**Trade-offs:**

| Topic | Implication |
| --- | --- |
| Same-origin | Simplifies cookies; single deploy/proxy |
| No JWT | Less SPA complexity; server session store needed |
| CSRF | Frontend must fetch token for mutations |
| vs guest cart | Anonymous session identity — ADR-0041 |