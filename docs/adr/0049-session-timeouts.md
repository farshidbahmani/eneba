# Session idle and absolute timeouts

**Status:** accepted (2026-11-25)  
**Phase:** 3 NFR (security)

**Context:** Stateful sessions ADR-0040; reservation TTL 20m ADR-0019; **no** remember-me in MVP.

**Decision:**

| Policy | Value |
| --- | --- |
| **Idle timeout** | **30 minutes**; renewed on each **authenticated** API request |
| **Absolute lifetime** | **24 hours** from login/session creation; **not** extended by activity |
| **`pending_payment`** | Does **not** extend idle or absolute timeouts |
| **Remember-me** | **OUT** |

**Decision — after expiry:**

- Buyer must **re-authenticate** for protected resources (order history, keys).

**Decision — isolation from commerce:**

- Session expiry **must not** cancel, alter, or corrupt existing **orders** or **payment processing**.
- Stripe webhooks and **reservation expiry** continue **independently** of browser session.

**OPEN:**

- Symfony session config (`gc_maxlifetime`, metadata handlers)
- Whether anonymous session uses same idle/absolute rules

**Trade-offs:**

| Topic | Implication |
| --- | --- |
| 24h absolute | Forces re-login daily even if active |
| 30m idle | Sensitive pages need activity |
| vs 20m reserve | Payment can outlive idle session if user pays within reserve window |