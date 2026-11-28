# Homepage blocks (MVP)

**Status:** accepted (2026-11-25)

**Context:** F-HOME requires multiple landing blocks, each backed by its own backend data source; frontend must not hardcode catalog or promo content.

**Decision — MVP blocks:**

| # | Block | Purpose |
| --- | --- | --- |
| 1 | **Hero banner** | Promo image, headline, CTA |
| 2 | **Best sellers** | Product cards (ranked/sorted list) |
| 3 | **Deals / on sale** | Products with deal pricing or deal tagging |
| 5 | **Category shortcuts** | Genre tiles linking into filtered store |

**Backend integration:**

- Each block has its **own query source** (ADR-0010); **public HTTP:** single aggregate — [ADR-0100](./0100-homepage-aggregate-endpoint.md).
- Frontend only renders API responses; **no hardcoded** products, banners, deals, or category lists.
- A **reusable homepage composition pattern** is allowed (e.g. layout registry, shared card DTOs) without merging unrelated blocks into a **single generic catalog query**.

**OPEN:**

- Exact “best seller” and “deal” selection rules (seed flags, sales price vs offer min price, time windows)
- Banner CMS shape (single active vs rotation)
- Block ordering and empty-state behavior

**Trade-offs:**

| Topic | Implication |
| --- | --- |
| Four endpoints | Satisfies “own service/database” spirit; slightly more API surface than monolith homepage DTO |
| Category shortcuts | Low-cost navigation; links must use same filter contract as store |
| Deals vs offers | Deal logic must not break “price from offers” model (ADR-0003) |
| Seeds | Homepage content manageable via fixtures per block type |