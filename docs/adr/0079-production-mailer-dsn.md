# Production outbound email: Symfony Mailer DSN

**Status:** accepted (2026-11-25)  
**Phase:** 5 Infrastructure

**Context:** Password reset ADR-0042; Mailpit in dev Compose ADR-0066; secrets ADR-0047; prod VPS ADR-0068; optional async email ADR-0066.

**Decision — transport (Option E1):**

- **Symfony Mailer** with provider-agnostic **`MAILER_DSN`** environment variable for **production** outbound email.

**Decision — DSN flexibility:**

- Support **standard SMTP** DSNs and **provider-specific API transports** supported by Symfony Mailer.
- **Exact email provider** and SMTP/API configuration — **OPEN** (operator supplies values).

**Decision — secrets:**

- Production operator supplies **`MAILER_DSN`** via **VPS deployment environment** (ADR-0047).
- **Never** commit production email credentials or embed them in **Docker images**.

**Decision — non-production:**

- **Mailpit** for **local development** and **CI** (ADR-0066, ADR-0067).

**Decision — excluded:**

- **No** VPS-managed **Postfix** or other **local SMTP server** on the host or in Compose for production relay.

**Scope boundary — remains OPEN (not this ADR):**

- Password-reset email **sync vs async** delivery
- **Messenger** routing for mail messages
- **Email templates** and content
- **Sender address** and **sender domain** (From)

**Related:** [ADR-0042](./0042-password-reset-tokens.md), [ADR-0066](./0066-local-docker-compose-topology.md), [ADR-0047](./0047-secrets-management.md).

**OPEN:**

- Dev/CI `MAILER_DSN` pointing at Mailpit SMTP port
- TLS requirements for production SMTP
- Bounce/complaint handling
- Rate limits on reset email endpoint (ADR-0037 numbers OPEN)

**Trade-offs:**

| Topic | Implication |
| --- | --- |
| DSN-only config | Swap provider without code change |
| Mailpit dev/CI | Matches local observability of reset flow |
| No Postfix on VPS | Fewer deliverability/spam duties on server |