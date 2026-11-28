# Secrets management (MVP)

**Status:** accepted (2026-11-25)  
**Phase:** 3 NFR (security)

**Context:** Key encryption ADR-0036; Stripe ADR-0007; session ADR-0040.

**Decision — approach:** **Option B** — environment-based secrets + **documented manual rotation** (no external vault in MVP).

**Required environment secrets:**

| Secret | Purpose |
| --- | --- |
| `DATABASE_URL` | PostgreSQL |
| `APP_SECRET` | Symfony app / session signing (verify CSRF coverage during config) |
| `KEY_ENCRYPTION_SECRET` | Digital key encryption (**separate** from `APP_SECRET`) |
| `STRIPE_SECRET_KEY` | Stripe API (test mode) |
| `STRIPE_WEBHOOK_SECRET` | Webhook signature verification |

**OPEN (extend at implementation):** Redis DSN/credentials, RabbitMQ DSN/credentials (ADR-0066); R2 API credentials for seed/import only (ADR-0074); production `MAILER_DSN` (ADR-0079).

**Decision — hygiene:**

- Env file layout — [ADR-0080](./0080-environment-files-layout.md): `infra/.env`, `backend/.env.local`, frontend local env; **no root `.env`**.
- `.env.example` templates — **placeholders only**.
- Production secrets via **deploy environment**, **never** in Git or **baked into images**.
- **Fail fast** at boot if required secrets missing/invalid.
- **Never** log secrets; no diagnostic endpoints exposing them.

**Decision — encryption key versioning:**

- Persist **encryption key version** with ciphertext (ADR-0036) to support **future rotation** without losing legacy keys.
- Document **manual rotation** for app secrets, Stripe keys, webhook secret, and encryption keys.

**Decision — session/CSRF:**

- **Verify** Symfony config: whether `APP_SECRET` suffices for session + CSRF; **do not** add duplicate secret without evidence; **do not assume** it covers every mechanism.

**OUT:**

- External secret vault integration (MVP).

**OPEN:**

- Exact validation rules at boot
- Rotation runbook location (`docs/` **OPEN**)
- Multi-version decryption in encryption service