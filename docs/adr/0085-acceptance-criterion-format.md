# Acceptance criterion wording format

**Status:** accepted (2026-11-25)  
**Phase:** 6 Specifications

**Context:** Central acceptance doc ADR-0084.

**Decision — pattern:** **F3 — Hybrid**

---

## RFC-style MUST (default for non-journey checks)

Use concise **MUST** statements for:

- API contracts
- Data integrity
- Validation rules
- Authorization
- Security invariants
- Concurrency
- System behavior

## Gherkin (journeys only)

Use **Given / When / Then / And** for:

- End-to-end **user journeys**
- **Multi-step workflows**, especially:
  - Checkout
  - Authentication
  - Payment
  - Reservation expiry
  - Digital key delivery

---

## Quality rules

- Each criterion describes **one independently verifiable** behavior.
- **Do not** combine unrelated requirements into one **AC-###**.
- Wording **objective**, **unambiguous**, **implementation-independent** where possible.
- Criteria MUST be **directly mappable** to automated tests; **not** every criterion uses Gherkin.

**API errors:** **AC-1** — [ADR-0182](./0182-acceptance-criteria-error-citations.md) (`operationId` + status + registry **`relativeType`**).

**Related:** [ADR-0084](./0084-acceptance-criteria-document.md), [ADR-0182](./0182-acceptance-criteria-error-citations.md).