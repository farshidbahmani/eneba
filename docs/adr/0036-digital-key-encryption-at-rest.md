# Digital key encryption at rest (application-level)

**Status:** accepted (2026-11-25)  
**Phase:** 3 NFR (security)

**Context:** Keys in PostgreSQL through available/reserved/allocated lifecycle (ADR-0020). Delivery only on authorized order detail (ADR-0006, ADR-0027).

**Decision — storage:**

- **AES-256-GCM** application-level encryption for every raw digital key **before** persistence.
- Persist **ciphertext**, **nonce**, and minimal decryption metadata (e.g. **encryption key version**).
- **Never** store plaintext keys in the database.

**Decision — secrets:**

- Encryption secret **outside** DB and repo; **environment-based** for MVP.
- **Never** expose encryption secrets to the frontend.
- **Key rotation strategy:** encryption key version field + manual rotation — ADR-0047

**Decision — decryption:**

- Decrypt **only** in backend memory on **explicitly authorized** fulfillment / **order-detail** paths for the **order owner**, order **`fulfilled`**.
- **Authenticated encryption** — reject on tag/auth verification failure.
- Dedicated **encryption service**, separate from catalog and order presentation.

**Decision — logging and exposure:**

- Raw keys **never** in logs, exception messages, error reports, analytics, list/search APIs, accidental serialization, or debug output.
- Avoid logging ciphertext with unnecessary sensitive correlators.
- Full key in **order detail** response only per ADR-0006; masking / reveal-on-click **OPEN**.

**OPEN:**

- Envelope encryption vs single app secret
- Seeding plaintext keys in fixtures (encrypt on load only)
- Backup/restore and key version migration

**Trade-offs:**

| Topic | Implication |
| --- | --- |
| App crypto vs pgcrypto | Portable, testable in PHPUnit with fixed test secret |
| Performance | Decrypt N keys on order detail acceptable for MVP |
| Compromised DB | Ciphertext only without env secret |