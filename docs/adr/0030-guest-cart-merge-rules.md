# Guest cart merge rules

**Status:** accepted (2026-11-25)

**Context:** Guest cart (ADR-0005); qty 1–5 per offer (ADR-0004); merge on login/register.

**Decision — duplicate offers:**

- Guest + account carts containing the **same offer** → **one** cart line.
- **Sum** quantities from both carts.
- **Clamp** to max **5**.
- Apply stock: **`finalQty = min(5, summedQty, availableStock)`** (sellable stock definition per ADR-0020: **`available`** keys count).

**Decision — zero stock:**

- If **available stock is 0**, keep line with **qty 0** or explicit **unavailable** state; **do not** silently remove the line (exact DTO **OPEN**).

**Decision — merge scope:**

- **No** inventory reservation during merge.
- Authoritative prices/stock at **`checkout/review`** (ADR-0024).

**Decision — buyer notice:**

- Notify buyer when quantity reduced due to **cap (5)** or **stock** (copy **OPEN**).

**OPEN:**

- Non-duplicate lines: concatenation order, guest vs account precedence for metadata
- Merge triggers: login only vs register too (both **intended** per ADR-0005)
- API response flags: `quantityClamped`, `reason`

**Trade-offs:**

| Topic | Implication |
| --- | --- |
| Silent clamp | Requires UI notification per user rule |
| qty 0 line | Cart UI must show unfulfillable until removed |
| No reserve | Race remains until order create |