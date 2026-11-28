# CQRS via Symfony Messenger (synchronous MVP)

**Status:** accepted (2026-11-25)  
**Phase:** 4 Architecture

**Context:** Catalog/Discovery split ADR-0050; layering ADR-0051; one PostgreSQL DB.

**Decision:**

- **Symfony Messenger** with explicit **Command** and **Query** message classes + dedicated **handlers**.
- **All handlers synchronous** in MVP (no async transport Day 1).
- Messenger config **allows** future async transports (e.g. reservation expiry) **without** requiring them now.
- Local **RabbitMQ** transport is provisioned in Compose (ADR-0066); **commerce-critical handlers stay sync** until a separate ADR approves async.
- **Implemented (2026-11-28):** selective async via [ADR-0197](./0197-async-messenger-rabbitmq-implementation.md) — webhook inbox processing, reservation sweeps, and mail; checkout commit and payment session creation remain synchronous HTTP.

**Excluded (MVP):**

- Event sourcing
- Domain event infrastructure

**Decision — context rules:**

- **Catalog:** product/offer **writes** via command handlers.
- **Discovery:** **read-only** query handlers; **no** Catalog write repositories; **no** mutation of canonical catalog data.
- **Order:** checkout may orchestrate Inventory, Catalog, Payment via **Application ports**; single vs multiple internal messages **OPEN**.

**Principle:**

- Messenger as **lightweight dispatch**, not distributed messaging or extra ceremony.

**OPEN:**

- Query return types (DTO vs arrays)
- Messenger middleware (validation, transaction)
- Which use cases are Message vs direct Application service

**Trade-offs:**

| Topic | Implication |
| --- | --- |
| Sync only | Simpler debugging; matches assignment timeline |
| Future async | Route `ExpireReservation` later to doctrine/redis transport |
| Query bus | Same messenger bus with naming convention or separate bus **OPEN** |