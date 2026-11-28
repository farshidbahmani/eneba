# Homepage `deals` block maximum size

**Status:** accepted (2026-11-25)  
**Phase:** 6 Specifications

**Context:** Deals block ADR-0128; homepage aggregate ADR-0100; curation ADR-0014.

**Decisions:**

- **HD-2** — at most **12** items in **`deals`**.
- **HO-1** — order follows **seed curation order**.

---

## Rule

On **`GET /api/v1/homepage`**:

- **`deals`** is a **`ProductCard[]`** with **≤ 12** elements.
- Selection: curated seed products with **`isDeal: true`** (ADR-0014, ADR-0128).
- **Ordering (HO-1):** **seed / fixture order** — preserve explicit curation sequence; first 12 eligible deals in that order.
- **Do not** add a separate **`dealsLimit`** field on the response.
- Fewer than 12 curated deals → return shorter array; none → **`[]`** (ADR-0143).

**Related:** [ADR-0128](./0128-homepage-deals-product-card.md), [ADR-0100](./0100-homepage-aggregate-endpoint.md).