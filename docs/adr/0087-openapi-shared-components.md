# OpenAPI shared components file

**Status:** accepted (2026-11-25)  
**Phase:** 6 Specifications

**Context:** Modular OpenAPI ADR-0083; EUR cents ADR-0009; pagination ADR-0056; Problem Details ADR-0055, ADR-0086.

**Decision — pattern:** **S1** — one centralized shared components file.

**Artifact:**

- **`docs/api/v1/_components.yaml`**

---

## Contents

- Define **reusable schemas** in one place, including at minimum:
  - **`UuidV4`** — pattern per ADR-0166 (ADR-0107)
  - **`MoneyCents`**
  - **`PaginatedMeta`** (ADR-0116)
  - **`ProductCard`**
  - **`ProductOffer`** (ADR-0126)
  - **`ProductDetail`**, **`ProductDetailResponse`** (ADR-0146)
  - **`CategoryShortcut`** (ADR-0148)
  - **`Platform`**, **`Region`**, **`Genre`** facet enums (ADR-0140)
  - **`ProductListSort`** (ADR-0150)
  - **`OrderSummary`**, **`OrderStatus`** (ADR-0156)
  - **`OrderDetail`**, **`OrderLine`**, **`OrderDetailResponse`** (ADR-0158)
  - **`PaymentStatus`**, **`FulfillmentStatus`** (ADR-0161)
  - RFC 9457 **`Problem`**
  - **`ValidationError`** (ADR-0163)
  - **`CheckoutConflict`** (ADR-0164)
- Add other **genuinely shared** schemas only when required by **multiple** context modules.

**Decision — module boundaries:**

- **Context-specific** schemas stay in the **owning** context module (`identity.yaml`, `order.yaml`, etc.).
- Context modules **MUST** reference shared schemas via **relative file `$ref`** paths — **no** duplicating shared definitions.

**Decision — money:**

- **`MoneyCents`** (and related fields) **MUST** represent **integer EUR cents** per ADR-0009 / ADR-0057.

**Decision — change control:**

- Changes to **shared** schemas **MUST** be reviewed for **compatibility** with **every referencing module**.

**Related:** [ADR-0083](./0083-modular-openapi-contract-first.md), [ADR-0086](./0086-problem-details-type-uris.md).

**OPEN:**

- Bundler **local vs remote** `$ref` resolution strategy
- Exact **OpenAPI fragment structure** of `_components.yaml` (wrapper vs bare `components:` block)
- Shared **parameters**, **headers**, **responses** vs schemas-only
- `ProductCard` field set — [ADR-0096](./0096-product-card-schema.md)
- Problem `type` registry: validation families in [ADR-0139](./0139-validation-problem-type-registry.md); full enum in `_components` **OPEN**

**Trade-offs:**

| Topic | Implication |
| --- | --- |
| Single `_components.yaml` | One edit affects many modules — review discipline required |
| Relative `$ref` | Works offline; bundling step may normalize |
| No premature shared schemas | Avoids kitchen-sink components file |