# Money fields: EUR cents, no `currency` property

**Status:** accepted (2026-11-25)  
**Phase:** 6 Specifications

**Context:** Single currency ADR-0009; ProductCard ADR-0096; shared components ADR-0087; validation ADR-0057.

**Decision — pattern:** **€1** — **omit `currency`** from all monetary fields in MVP.

---

## Rules

- **EUR only** (ADR-0009).
- Monetary API fields: **integer cents** with **`Cents` suffix** — e.g. `priceCents`, `listingPriceCents`, `referencePriceCents`, `totalCents`.
- Document centrally in **`docs/api/v1/_components.yaml`**: all **`*Cents`** values are **EUR** minor units.
- Apply consistently across **ProductCard**, **MoneyCents**, **cart**, **checkout**, **order**, **payment** schemas.
- **Never** use floating-point for money.
- **Do not** add optional or required **`currency`** properties in MVP request/response schemas.

**`MoneyCents` schema:** reusable integer — [ADR-0115](./0115-money-cents-schema.md).

**Related:** [ADR-0009](./0009-single-currency-eur.md), [ADR-0087](./0087-openapi-shared-components.md).