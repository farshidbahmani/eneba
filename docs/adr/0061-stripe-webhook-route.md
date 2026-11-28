# Stripe webhook HTTP endpoint

**Status:** accepted (2026-11-25)  
**Phase:** 4 Architecture (REST / integration)

**Decision — path:** **`POST /api/webhooks/stripe`** (Option A).

**Not** part of **`/api/v1`** buyer-facing contract (ADR-0060).

**Requirements:**

- **POST only**; reject other methods.
- **No** session auth; **CSRF exempt** (ADR-0043).
- Verify **`Stripe-Signature`** on **raw body** with webhook signing secret.
- **400** if signature missing/invalid.
- Persist verified event ids (**unique**); **200** on duplicate without side effects (ADR-0046).
- Durable, idempotent processing; terminal order rules ADR-0033.

**OPEN:**

- Controller class location (`Payment\Interface` vs `Shared`)
- Rate limit R4 application details
- Problem Details on 400 vs empty body