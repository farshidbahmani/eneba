# Bounded contexts (modular monolith)

**Status:** accepted (2026-11-25)  
**Phase:** 4 Architecture

**Deployment:** one Symfony app, one PostgreSQL database. **No** microservices, **no** second DB, **no** external event bus in MVP.

**Contexts (6):**

| Context | Owns |
| --- | --- |
| **Identity** | Authentication, users, sessions, password reset |
| **Catalog** | Products, offers, sellers (data), genres, seeds/write-side catalog rules, `referencePriceCents`, `isDeal`, `salesCount`, cover URLs |
| **Discovery** | Read models & queries: store listing, filters, sort, search (pg_trgm), homepage blocks, PDP **read** views |
| **Inventory** | Digital key rows, availability, **reserve / allocate / release**, stock counts |
| **Order** | Cart, checkout review/commit, orders, order lines, snapshots, lifecycle (statuses ADR-0028+) |
| **Payment** | Stripe, Payment Intents, webhooks, signature verify, refunds, payment/refund display state |

**CQRS seam:**

- **Catalog** = **write** model and domain rules for product/offer.
- **Discovery** = **read** side; **must not** mutate canonical catalog data; may use derived/read projections from Catalog (same DB).

**Allowed dependency direction (MVP):**

```
Identity  ← (used by) Order, Payment (actor), Inventory (authz hooks as needed)

Discovery → Catalog (read-only ports)
Order     → Catalog, Inventory, Payment, Identity
Payment   → Order (and Stripe); webhooks drive Order/Inventory via application orchestration
Inventory → Catalog (offer id reference only, not business orchestration upward)

Catalog   ↛ Order, Inventory (no upward calls)
Discovery ↛ Order, Payment, Inventory (reads only via queries/DB projections)
```

Exact Symfony module boundaries and forbidden imports enforced in a **follow-up** decision.

**OPEN:**

- Physical folder layout (`src/Identity`, etc.)
- Whether Discovery reads via shared DB projections vs Catalog application ports
- Cross-context integration style (sync application services vs shared tables with clear ownership)

**Out of scope:**

- Merging Payment into Order
- Separate Discovery microservice