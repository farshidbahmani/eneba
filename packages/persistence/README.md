# marketplace/persistence

Shared Doctrine entities for **Catalog**, **Storefront** (ADR-0200), and **Cms** (ADR-0203 Phase 2) tables.

Consumed by:

- `backend/` — Discovery read APIs
- `admin/` — storefront content writes (Phase 2+)

**Schema migrations** for these tables live only in `admin/migrations/`.

Local install via Composer path repository:

```json
"marketplace/persistence": "@dev"
```