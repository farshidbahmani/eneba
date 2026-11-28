# Discovery read access (shared tables)

**Status:** accepted (2026-11-25)  
**Phase:** 4 Architecture

**Decision — Option A (logical CQRS, physical shared schema):**

- Discovery reads **same PostgreSQL tables** as Catalog writes.
- **No** duplicate `discovery_*` tables or **views** in MVP.
- **No** synchronous projection writes; **no** duplicated read-model storage.

**Constraints:**

- Discovery **never** INSERT/UPDATE/DELETE on Catalog-owned tables.
- Query handlers use **read-only** repositories/SQL via explicit **query contracts/ports**.
- **Catalog** sole owner of canonical product/offer **writes**.
- Search/filter indexes (incl. **pg_trgm**) in **shared schema**; migrations have **explicit ownership** (Catalog and/or Discovery Infrastructure, documented) without second write model.
- **`listingPriceCents`** computed in SQL per **ADR-0011**.

**OPEN:**

- Table ownership documentation in DB design doc
- Whether Discovery infrastructure may define migrations only for indexes (no columns)

**Trade-offs:**

| Topic | Implication |
| --- | --- |
| Code CQRS only | Fastest MVP; discipline via reviews/deptrac |
| Shared schema | Clear migration ownership needed |
| Read repos | Must not expose save() to Discovery handlers |