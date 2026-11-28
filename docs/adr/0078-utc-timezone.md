# UTC time zone standard

**Status:** accepted (2026-11-25)  
**Phase:** 5 Infrastructure

**Context:** Reservation TTL ADR-0019; session timeouts ADR-0049; password reset TTL ADR-0042; JSON logging timestamps ADR-0076; VPS deploy ADR-0068.

**Decision — policy:** **TZ1** — **UTC everywhere** for application behavior; **do not** depend on VPS host local timezone.

---

## Stack configuration

| Layer | Rule |
| --- | --- |
| **Docker containers** | Set **`TZ=UTC`** on all relevant containers |
| **PostgreSQL** | **`timezone = UTC`** |
| **PHP** | **Default timezone UTC** |
| **Symfony / application** | Date/time handling in **UTC** |
| **Persistence** | Timestamps stored **consistently in UTC** |
| **Logs** | PHP-FPM, Messenger workers, PostgreSQL, Nginx use **UTC where configurable** (ADR-0076) |

**Decision — API:**

- Return timestamps as **ISO-8601** with **`Z` (UTC)**, e.g. `2026-11-25T14:00:00Z`.

**Decision — domain timers (all UTC semantics):**

- Order timestamps
- Reservation TTL (20m — ADR-0019)
- Session idle/absolute expiration (ADR-0049)
- Password-reset token expiration (ADR-0042)
- Scheduled / background tasks (when implemented)

**OUT / OPEN:**

- **Storefront localized** timestamp display — **OPEN**; **local-time formatting OUT** for MVP UI scope.

**Related:** [ADR-0076](./0076-application-logging-monolog.md), [ADR-0066](./0066-local-docker-compose-topology.md).

**OPEN:**

- Whether API accepts client offsets on input (assume UTC-only **OPEN**)
- Doctrine `datetime` vs `datetimetz` column types
- Cron/worker scheduler timezone (`cron` on VPS host vs container)
- `DateTimeImmutable` enforcement in domain
- Frontend parsing/display (raw ISO strings only in MVP **OPEN**)

**Trade-offs:**

| Topic | Implication |
| --- | --- |
| UTC end-to-end | TTL math independent of VPS region |
| `Z` in JSON | Clear contract; no implicit local offset |
| Host TZ ignored | Explicit `TZ` in Compose required |