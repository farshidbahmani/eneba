# Inventory reservation locking (PostgreSQL)

**Status:** accepted (2026-11-25)  
**Phase:** 4 Architecture

**Context:** Specific key rows ADR-0020; all-or-nothing order create ADR-0022; concurrency test ADR-0016.

**Decision — mechanism:** **Option A**

- Isolation: **`READ COMMITTED`** (default Postgres); **Serializable not required** for MVP.
- Select `available` keys for offer, **deterministic order** (e.g. **id ASC**).
- **`LIMIT`** = requested quantity per line.
- **`FOR UPDATE SKIP LOCKED`** inside order-creation transaction.
- Same transaction: `available` → `reserved`, link to order/order lines.
- **All-or-nothing** across **all** lines; insufficient qty → **full rollback** (locks released).
- **Never** double-allocate a key.

**Decision — contention:**

- Row temporarily locked ≠ permanently unavailable.
- **Bounded** retry/recheck at transaction boundary where appropriate.
- Return **insufficient inventory** when stock genuinely insufficient after skip/recheck.

**Decision — transaction hygiene:**

- Keep transactions **short**.
- **No** Stripe or other **external I/O** while holding inventory row locks.

**Decision — testing:**

- Concurrency integration tests on **real PostgreSQL** (not SQLite/mocks).
- **30 concurrent / 20 keys** scenario must prove: **20** success, **10** reject, **no** duplicate allocation, **no** negative stock, resilient to scheduling (not flaky).

**OPEN:**

- Exact retry count/backoff ms
- Whether retry applies per line or whole order create
- Index `(offer_id, state, id)` for scan performance

**Trade-offs:**

| Topic | Implication |
| --- | --- |
| SKIP LOCKED | Contenders skip taken rows; may need recheck loop within same TX |
| READ COMMITTED | Standard; relies on row locks not serializable anomalies |
| Stripe after commit | Aligns with ADR rule 8 — **follow-up** transaction boundary ADR |