# REST API version prefix

**Status:** accepted (2026-11-25)

**Path style:** [ADR-0093](./0093-rest-url-path-conventions.md).  
**Phase:** 4 Architecture (REST)

**Decision — Option A:**

- All versioned JSON **application** routes under **`/api/v1/...`**
  - Identity/auth, catalog, search, cart, checkout, orders, account, CSRF token, etc.
- **Single** maintained version in MVP: **v1**.
- SPA client base path **`/api/v1`**.
- **No** parallel unversioned aliases for application endpoints.

**Infrastructure (may sit outside v1):**

- e.g. **health** checks — path **OPEN** in infra doc.

**Stripe webhook:** ADR-0061 (`POST /api/webhooks/stripe`, outside v1).

**Trade-offs:**

| Topic | Implication |
| --- | --- |
| v1 only | No dual maintenance |
| Webhook outside v1 | Common pattern; CSRF exempt per ADR-0043 |