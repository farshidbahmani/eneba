# Application logging: Monolog and environment formatters

**Status:** accepted (2026-11-25)  
**Phase:** 5 Infrastructure

**Context:** Containerized PHP/workers ADR-0068; CI Compose ADR-0067; secrets ADR-0047; key encryption ADR-0036; password/auth ADR-0038/0040.

**Decision — pattern:** **L3** — environment-specific **formatter only**; **one** business logging approach (no duplicate logging stacks).

---

## Development

- **Monolog** → **stderr**, **line-oriented** human-readable text.
- Optimize for **local debugging** readability.

## Production and CI

- **Monolog** → **stderr**, **structured JSON**.
- Consistent fields where applicable:
  - `level`
  - `message`
  - `request_id`
  - `context`
  - **timestamp**
- **Sanitize** `context` before logging.
- **Same structure** across **PHP-FPM** and **Messenger workers**.

---

## Common requirements

- All application logs → **stdout/stderr**, **not** container-local log files.
- **Docker** captures container logs; inspect locally via **`docker compose logs`**.
- **Never** log:
  - passwords
  - session IDs
  - authentication tokens
  - Stripe secrets
  - raw payment data
  - encryption secrets
  - **decrypted digital game keys**
- **Avoid unnecessary PII**.
- **Request correlation ID** middleware — **OPEN** (field reserved in JSON schema).
- Environment-specific formatter MUST **not** fork into separate business logging implementations.

**Related:** [ADR-0047](./0047-secrets-management.md), [ADR-0036](./0036-digital-key-encryption-at-rest.md).

**OPEN:**

- VPS **log retention** and rotation on host
- **Centralized** logging (Loki, Cloudflare, etc.)
- Separate **audit trail** for authorized digital-key access (product/security)
- Nginx access log format (not covered here)
- Monolog channel/handlers naming
- CI log verbosity vs prod parity

**Trade-offs:**

| Topic | Implication |
| --- | --- |
| JSON in prod/CI | Parseable in `docker compose logs` and future aggregators |
| Text in dev | Faster printf debugging |
| Single Monolog stack | Formatter swap per `APP_ENV` |
| `request_id` OPEN | JSON may omit or use placeholder until middleware lands |