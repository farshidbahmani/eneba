# Order and key authorization (buyer-scoped)

**Status:** accepted (2026-11-25)  
**Phase:** 3 NFR (security)

**Context:** Order detail keys ADR-0006/0036; session auth ADR-0040. **Option C** — Voters + repository scoping.

**Decision — authorization model:**

- Symfony **`ORDER_VIEW` Voter**: grant only if `order.buyer === currentUser`.
- **All** buyer-facing order repository reads **scoped** to authenticated buyer.
- Same rules for **nested** resources and **digital key** decryption — **no decrypt** before authorization passes.
- **Never** trust buyer id from client payloads.

**Decision — endpoints:**

| Endpoint | Rule |
| --- | --- |
| `GET /orders` | Current buyer's orders only; **no** client buyer id param |
| `GET /orders/{id}` | Filter by **order id + current buyer id** |
| Cross-owner or missing | **404 Not Found** (not **403**) |
| Other buyer's keys | **404**; same indistinguishable behavior |

**Decision — required integration tests:**

- Buyer lists/views own orders
- Buyer **cannot** view another's order by id change
- Buyer **cannot** retrieve another's keys
- Unauthorized access **never** triggers key decryption
- Non-existent and cross-owner ids → **indistinguishable 404**

**OPEN:**

- Voter attribute names, Symfony security attributes on controllers
- Admin bypass (none in MVP)

**Trade-offs:**

| Topic | Implication |
| --- | --- |
| 404 vs 403 | Slightly weaker debug for attacker; better enumeration resistance; **`type`** **`/problems/not-found`** — ADR-0172 |
| Double layer | Voter catches mistakes if query scope wrong |
| Decrypt after auth | Service layer ordering requirement |