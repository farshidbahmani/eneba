# Confirmed technology stack (assignment build)

**Status:** accepted (2026-11-25). **Do not reopen** without explicit change request.

For the Eneba intern assignment implementation, the team confirmed: **PHP 8.4+** with **Symfony** backend, **React + TypeScript + Vite** frontend, **REST** API, **PostgreSQL** database, and **no real money**, per the official PDF and author confirmation. **Payment provider:** Stripe Test Mode — see [ADR-0007](./0007-stripe-test-mode-payments.md) (does not reopen frontend/backend/DB choices).

These choices satisfy the official minimum (React, PHP, REST, any DB) and supersede earlier exploratory preferences where they differ (e.g. GraphQL, Go). They do not by themselves mandate Symfony internals (CQRS, Messenger, etc.)—those remain separate discovery decisions.

**Traceability:** see `docs/requirements/official-assignment-summary.md` (baseline locked) and technical rows T-FE-REACT, T-FE-TS, T-BE-LANG, T-API, T-DB, T-NOMONEY.