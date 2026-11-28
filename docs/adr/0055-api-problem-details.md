# API error format (Problem Details)

**Status:** accepted (2026-11-25)  
**Phase:** 4 Architecture (REST)

**Decision:**

- **RFC 9457** Problem Details, media type **`application/problem+json`**.
- Standard fields: **`type`**, **`title`**, **`status`**, **`detail`**, **`instance`**.
- **Extension** fields for structured extras.

**Decision — unified format:**

- **Validation** failures use same format; field issues via extension e.g. **`errors`**.
- **CSRF** → **403** Problem.
- **Cross-owner / missing order** → **404** Problem (ADR-0044).
- **Checkout review drift** → **409** Problem; may include **`checkoutConflicts`** (line price/stock diffs).
- **Validation** → **422** Problem (Symfony Validator mapping).

**Decision — `type` URIs:** Relative paths in contract; absolute HTTPS at runtime — [ADR-0086](./0086-problem-details-type-uris.md).

**Shared schema:** [ADR-0122](./0122-problem-json-schema.md).

**`errors`:** [ADR-0163](./0163-validation-error-schema.md). **`checkoutConflicts`:** [ADR-0164](./0164-checkout-conflicts-schema.md).

**Principle:**

- Frontend **one** centralized error parser.

**Trade-offs:**

| Topic | Implication |
| --- | --- |
| 9457 vs 7807 | Current standard; libraries may still say 7807 |
| 409 richness | SPA can refresh review from `checkoutConflicts` |