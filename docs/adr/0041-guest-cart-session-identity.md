# Guest cart via anonymous Symfony session

**Status:** accepted (2026-11-25)  
**Phase:** 3 NFR / commerce continuity

**Context:** Guest cart ADR-0005; merge rules ADR-0030; session auth ADR-0040.

**Decision — identity:**

- **Anonymous Symfony session** for visitors before authentication.
- Guest cart persisted **server-side**, keyed by **session identity** (not client-supplied ids).
- Same cookie model: **HttpOnly**, **Secure**, **SameSite=Lax**.
- **Never** accept guest cart owner id from localStorage or untrusted request fields.
- Cart **mutations** require **CSRF** validation (ADR-0040).

**Decision — login / registration merge sequence:**

1. Load guest cart for **current** anonymous session.
2. Merge into authenticated buyer cart per **ADR-0030**.
3. **Persist** merged buyer cart.
4. **`session.migrate()`** / Symfony session ID regeneration (fixation mitigation, ADR-0040).
5. Guest cart must **not** be reusable or merged again after successful migration.

**Decision — safety:**

- Merge is **transactional** and **idempotent** (retries must not duplicate quantities).
- Guest cart must **not** be lost during session ID regeneration.

**Cart persistence:** ADR-0065 (PostgreSQL, Order context).

**OPEN:**
- Clearing anonymous cart payload post-migrate
- Implementation detail in architecture phase

**Trade-offs:**

| Topic | Implication |
| --- | --- |
| vs separate cookie | One session subsystem |
| migrate() | Must merge **before** migrate and re-attach cart to user |
| Session fixation | Same flow covers guest→buyer upgrade |