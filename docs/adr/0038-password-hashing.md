# Password hashing (Symfony PasswordHasher)

**Status:** accepted (2026-11-25)  
**Phase:** 3 NFR (security)

**Decision:**

- Use Symfony **`auto`** **PasswordHasher** (native component; **no** manual hashing).
- **Policy:** prefer **Argon2id** on PHP 8.4+ when supported; **bcrypt** as documented fallback if Argon2id unavailable.
- Document minimum acceptable hasher parameters and environment-specific behavior in **security documentation** (content **OPEN** until written).
- Verify **dev, CI, and production** use supported, sufficiently strong configurations.

**Decision — secrets handling:**

- Store **password hashes only**; **never** plaintext passwords.
- **Never** log plaintext passwords, **password-reset tokens**, or other auth secrets.

**Password rules & lockout:** ADR-0039.

**Trade-offs:**

| Topic | Implication |
| --- | --- |
| `auto` | Symfony upgrades default algorithm over time |
| bcrypt fallback | Weaker but portable test envs |
| Argon2id | Better resistance; verify ext-sodium |