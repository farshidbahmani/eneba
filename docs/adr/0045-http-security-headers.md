# HTTP security headers

**Status:** accepted (2026-11-25)  
**Phase:** 3 NFR (security)

**Context:** Same-origin deploy ADR-0040; Stripe.js client integration ADR-0007.

**Decision — production (HTTPS): all IN**

| ID | Header / control | Rule |
| --- | --- | --- |
| H1 | `Strict-Transport-Security` | **Production HTTPS only**; **disable** on local HTTP dev |
| H2 | `Content-Security-Policy` | Restrictive; allowlist same-origin assets + **minimum** Stripe/payment origins |
| H3 | `X-Content-Type-Options` | `nosniff` |
| H4 | Clickjacking | Prefer CSP `frame-ancestors 'none'`; **`X-Frame-Options: DENY`** fallback |
| H5 | `Referrer-Policy` | `strict-origin-when-cross-origin` |
| H6 | `Permissions-Policy` | Disable unnecessary features (camera, microphone, geolocation, etc.) |

**Decision — scope:**

- Apply headers on **HTML and API** responses where appropriate.

**Decision — CSP rollout:**

- Use **Content-Security-Policy-Report-Only** in dev/test to discover legitimate sources before **enforce** in production.
- **No** broad `unsafe-inline` / `unsafe-eval` shortcuts solely for Stripe or frontend convenience.

**OPEN:**

- Exact CSP directive strings, Stripe allowlisted origins
- HSTS `max-age` / `includeSubDomains`
- Per-environment Symfony config

**Trade-offs:**

| Topic | Implication |
| --- | --- |
| Report-Only first | Safer tuning; need reporting endpoint **OPEN** |
| Stripe in CSP | `script-src`, `connect-src`, `frame-src` for Elements **OPEN** |
| API JSON | CSP less critical on API but other headers still apply |