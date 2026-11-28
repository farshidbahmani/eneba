# Local Stripe webhooks via Stripe CLI

**Status:** accepted (2026-11-25)  
**Phase:** 5 Infrastructure

**Context:** Webhook route ADR-0061; idempotency and signature ADR-0046; secrets ADR-0047; local dev HTTP ADR-0066; CI without live Stripe ADR-0067.

**Decision — local development (Option W1):**

- **Stripe CLI** installed and run on the **developer host** (not a Docker Compose service).
- Forward events to:  
  **`http://localhost/api/webhooks/stripe`**
- Forwarding target **must** reach Symfony **through Nginx**, **not** the Vite dev server directly.

**Decision — secrets (local):**

- Use the webhook signing secret **printed by Stripe CLI** (`stripe listen`) as local **`STRIPE_WEBHOOK_SECRET`** in **`.env`**.
- Local webhook secret **separate** from production (ADR-0047).
- **Never** commit local secret; **`.env`** remains **gitignored**.

**Decision — verification:**

- Symfony MUST verify Stripe signatures using the **raw request body**, **same behavior as production** (ADR-0046).

**Decision — documentation:**

- README MUST document Stripe CLI **installation**, **authentication**, and **`stripe listen`** usage (exact commands **OPEN** at implementation).

**Decision — CI and Compose:**

- Stripe CLI is a **host development tool** only — **not** required in **Docker Compose**.
- **Local live webhook forwarding** is **optional** for developers and **must not** be required in **CI** (ADR-0067).

**Related:** [ADR-0061](./0061-stripe-webhook-route.md), [ADR-0046](./0046-stripe-webhook-idempotency-store.md), [ADR-0066](./0066-local-docker-compose-topology.md).

**OPEN:**

- Stripe **test doubles / fixtures** strategy in CI (ADR-0067)
- Optional **Makefile** (or equivalent) target wrapping `stripe listen`
- Local forward URL port if Nginx binds non-default host port
- `stripe trigger` events documented for common flows
- Dashboard webhook endpoint vs CLI-only in local dev

**Trade-offs:**

| Topic | Implication |
| --- | --- |
| Host CLI | Simple; each dev installs Stripe CLI |
| Nginx path | Matches prod routing; CSRF exempt per ADR-0043 |
| Optional locally | CI stays deterministic without Stripe network |