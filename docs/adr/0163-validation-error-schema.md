# Shared `ValidationError` and Problem `errors` extension

**Status:** accepted (2026-11-25)  
**Phase:** 6 Specifications

**Context:** Problem schema ADR-0122; validation ADR-0057; Problem Details ADR-0055; shared components ADR-0087.

**Decision — pattern:** **ER-1** — framework-independent **`errors`** array.

---

## `ValidationError` (`_components.yaml`)

| Property | Type | Rule |
| --- | --- | --- |
| **`field`** | string | **API** property or query parameter name (e.g. `email`, `genre`, `limit`, `q`) |
| **`message`** | string | Concise, human-readable explanation |

## `errors` extension

- On RFC 9457 **`Problem`** responses when validation is **field-specific**:
  - **`errors`:** array of **`$ref: ValidationError`**
- When the error is **not** field-specific: **omit** **`errors`** or use **`[]`** — **do not** require the extension on every Problem.

**Example:**

```json
{
  "type": "/problems/discovery/invalid-filter",
  "title": "Invalid filter",
  "status": 422,
  "detail": "One or more filter values are invalid.",
  "errors": [
    { "field": "genre", "message": "Unknown genre value." }
  ]
}
```

## Implementation (Symfony)

- Map Symfony Validator violations to **`field`** + **`message`** at the **HTTP boundary** (ADR-0057).
- **Do not** expose Symfony class names, internal constraint codes, or **`propertyPath`** strings on the wire.
- **Same** structure in **all** API contexts (Identity, Discovery, Order, Payment, …).

**Related:** [ADR-0122](./0122-problem-json-schema.md), [ADR-0057](./0057-request-and-domain-validation.md), [ADR-0139](./0139-validation-problem-type-registry.md).