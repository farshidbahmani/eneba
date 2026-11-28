# Cart add/update validation

**Status:** accepted (2026-11-25)

**Context:** Qty 1–5 (ADR-0004); no reservation in cart; stock = `available` keys (ADR-0020).

**Decision — add / update (explicit buyer action):**

- **Reject** if requested qty &gt; **`min(5, availableStock)`**.
- Server returns clear validation error with **current available stock**.
- **No** silent clamp on add/update.

**Decision — stock drops after line already in cart:**

| Situation | Behavior |
| --- | --- |
| Stock → **0** | Keep line; effective qty **0**; mark **`unavailable`** |
| Stock &gt; 0 but **&lt;** cart quantity | Keep **requested** quantity unchanged; mark **`requiresQuantityAdjustment`** (name **OPEN** in API); show **available** qty clearly |
| | **Do not** silently reduce stored quantity |

- Buyer must **explicitly** set valid qty before checkout.
- **Qty 0** only as unavailable state — **excluded** from checkout **review**, **order create**, and totals.

**Decision — authority:**

- Server authoritative.
- **Review** and **create** revalidate all quantities and stock.

**OPEN:**

- Exact API field names and HTTP status codes
- Whether `requiresQuantityAdjustment` blocks review with 422 or allows review with warnings
- Periodic cart refresh vs on-read adjustment

**Trade-offs:**

| Topic | Implication |
| --- | --- |
| No silent clamp | Honest cart; more buyer action |
| vs merge clamp | Merge (ADR-0030) clamps on login; cart edits stricter |
| Stale high qty | Checkout blocked until buyer fixes |