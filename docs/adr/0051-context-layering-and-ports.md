# Per-context layering and cross-context ports

**Status:** accepted (2026-11-25)  
**Phase:** 4 Architecture

**Context:** Six bounded contexts ADR-0050.

**Decision — layers (all six contexts):**

| Layer | Responsibility |
| --- | --- |
| **Domain** | Entities, value objects, domain services, invariants (framework-free) |
| **Application** | Use cases, commands/queries, orchestration, transaction boundaries |
| **Infrastructure** | Doctrine persistence, Stripe, encryption, mail, Symfony adapters |
| **Interface** | HTTP controllers, CLI (seeds), message consumers |

**Decision — Doctrine:**

- Domain **independent** of Symfony/Doctrine.
- Prefer **pure** domain types **without** Doctrine attributes.
- Persistence mapping/adapters in **Infrastructure** (exact mapper strategy **OPEN**).

**Decision — cross-context:**

- **Application ports** (explicit interfaces) only for cross-context calls.
- **No** controller → foreign repository.
- **No** direct access to another context's Infrastructure or Domain internals.
- Dependencies **explicit**; module boundaries **enforced** (mechanism **OPEN**: deptrac, manual review).

**Decision — pragmatism:**

- Controllers **thin**; rules in **Domain**; Application **coordinates** + transactions.
- **No** extra generic frameworks solely to enforce pattern.

**OPEN:**

- Namespace/folder convention (`src/Order/Domain/...`)
- Symfony bundle per context vs single app with namespaces
- Port naming (`CatalogOfferReader`, etc.)