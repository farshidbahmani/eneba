# Password policy and login lockout

**Status:** accepted (2026-11-25)  
**Phase:** 3 NFR (security)

**Context:** Password hashing ADR-0038; auth rate limits R1 (ADR-0037).

**Decision — password policy:**

| Rule | Value |
| --- | --- |
| Minimum length | **12** characters |
| Complexity | **No** mandatory upper/lower/digit/symbol |
| Maximum length | **72** characters |
| Truncation | **Never** silently truncate |
| Scope | Same validation at **register**, **login**, **password reset** |
| Algorithm | **Argon2id** with secure parameters for environment (align with ADR-0038 / Symfony hasher config) |

**Decision — account lockout:**

- After **10** failed login attempts for an account within a **rolling 15-minute** window → block login for that **account** for **15 minutes**.
- **In addition to** R1 rate limiting (not replaced).
- Track by **account**; **IP-only lockout OUT**.
- IP rate limits remain separate safeguard.
- **Successful** login resets failed-attempt counter for that account.
- **No** permanent lockout from failed attempts alone.

**Decision — information disclosure:**

- Login failures use **generic** error message (no account-exists leak; no “temporarily locked” leak in message — lockout behavior **OPEN** in UX copy while staying generic).

**OPEN:**

- Exact generic message text
- Whether locked accounts consume attempt during block window
- Storage of attempt counters (Redis vs DB)

**Trade-offs:**

| Topic | Implication |
| --- | --- |
| Generic errors | Harder UX; better enumeration resistance |
| 72 max | Align with bcrypt 72-byte limit; Argon2id still bounded |
| Rolling window | Requires timestamped attempt log or sliding counter |