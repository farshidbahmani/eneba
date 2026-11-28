# Catalog product types (MVP)

**Status:** accepted (2026-11-25)

**Context:** Assignment needs a realistic Eneba-style store with filters and multi-offer product pages. Team prioritizes depth on checkout, inventory, and payment over catalog breadth.

**Decision:**

- **MVP catalog:** **game keys only** (PC and console redemption platforms).
- **Categories:** genre-style facets (e.g. Action, RPG, Adventure, Strategy, Sports) for browsing/filtering.
- Each purchased unit = **one unique game key** (consistent with digital key inventory model).
- **Out of MVP scope:** gift cards, DLC, subscriptions, software keys (and their business rules).

**Extensibility:**

- Model products with a **product type** (or equivalent) so new digital types can be added later without breaking game-key flows.
- Game-key-specific rules stay in game-key paths; do not implement non-MVP type rules now.

**Trade-offs:**

| Topic | Implication |
| --- | --- |
| Narrow MVP | Fewer attribute matrices; seeds focus on platform/region/offer competition |
| Console vs PC | Platform slugs `pc`, `ps5`, `xbox-series`, `switch` — [ADR-0141](./0141-mvp-facet-enum-members.md) |
| “DLC” as out of scope | Base-game keys only in seeds; avoid product types that imply add-on entitlement rules |
| Future types | Type discriminator + optional type-specific modules later; avoid hard-coding “everything is a key” in API names |