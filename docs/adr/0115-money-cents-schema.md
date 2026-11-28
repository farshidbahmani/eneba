# `MoneyCents` shared OpenAPI schema

**Status:** accepted (2026-11-25)  
**Phase:** 6 Specifications

**Context:** EUR cents without currency field ADR-0114; shared components ADR-0087.

**Decisions:**

- **M-1** — reusable **`MoneyCents`** schema in **`docs/api/v1/_components.yaml`**.
- **MC-1** — **`type: integer`**, **`minimum: 0`** only; **no** schema **`maximum`** in MVP.

---

## Schema definition (normative)

- **`type`:** `integer`
- **`minimum`:** `0`
- **No** `maximum` cap in MVP.
- **`description`:** Monetary amount denominated in **EUR cents**.

## Usage

- Monetary response/request fields **MUST** use **`$ref`** to **`MoneyCents`** — **do not** duplicate inline integer money definitions.
- Property names **MUST** keep explicit **`Cents` suffix** (e.g. `priceCents`, `listingPriceCents`, `totalCents`).
- **No** `currency` property (ADR-0114).
- **No** object wrapper (no `{ amountCents }` envelope in MVP).

**Related:** [ADR-0114](./0114-money-eur-cents-without-currency-field.md), [ADR-0087](./0087-openapi-shared-components.md).