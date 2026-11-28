# Buyer authentication (MVP)

**Status:** accepted (2026-11-25)

**Context:** F-AUTH requires account creation and sign-in; checkout and order history are authenticated. Security details are deferred but scope must be clear.

**Decision — IN:**

- **Registration** with email and password
- **Login** and **logout**
- **Forgot password** with secure, **time-limited**, **single-use** reset token
- **Password reset** completion flow
- **Authenticated** checkout and order history (guest browse + guest cart per ADR-0005)

**Decision — OUT (MVP):**

- **Email verification** on signup
- **Social login**
- **MFA**
- Other account features unless later justified

**OPEN (security / architecture phase):**

- Password rules (minimum length, complexity)
- Password hashing algorithm and parameters
- Rate limiting (login, reset request)
- Reset token expiration and invalidation semantics
- Session vs JWT vs cookie transport (architecture phase; not reopened here)

**Trade-offs:**

| Topic | Implication |
| --- | --- |
| Reset without verify | Email deliverability needed for reset only; no “unverified buyer” state |
| Assignment depth | Reset flow is more than PDF minimum; justified by security narrative |
| Token storage | Single-use + expiry must be testable; no secrets in logs |