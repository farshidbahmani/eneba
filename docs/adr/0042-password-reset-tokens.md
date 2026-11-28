# Password reset tokens

**Status:** accepted (2026-11-25)  
**Phase:** 3 NFR (security)

**Context:** Auth scope ADR-0013; password policy ADR-0039; generic auth messaging.

**Decision — model:** **Option A**

- Generate **cryptographically secure** random token (≥ **256 bits** entropy).
- Send **raw token only** in password-reset **email link**.
- Store in PostgreSQL: **SHA-256 hash only** + user reference + created/expiry + **used-at** / revocation metadata.
- Validate by hashing submitted token and **constant-time** compare to stored hash.
- **TTL:** **60 minutes**.
- **Single use:** invalidate immediately after successful password reset.
- **Password change:** invalidate **all** outstanding reset tokens for that user on any password change.
- Token consumption **atomic** (no concurrent successful reuse).

**Decision — disclosure:**

- Password-reset **request** responses **generic** whether or not email exists (enumeration resistance).

**Decision — logging:**

- Never log or expose raw reset tokens in logs, exceptions, analytics, or API responses.

**OPEN:**

- Email delivery (SMTP / Symfony Mailer)
- Reset link URL shape on same-origin frontend
- Hash algorithm alternative (HMAC with pepper **OPEN**)

**Trade-offs:**

| Topic | Implication |
| --- | --- |
| SHA-256 vs PasswordHasher on token | Fast compare; pepper optional **OPEN** |
| Email dependency | Reset flow needs mailer in deploy |
| Atomic use | DB row lock or `UPDATE … WHERE used_at IS NULL` |