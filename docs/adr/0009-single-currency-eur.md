# Single currency (EUR) and money representation

**Status:** accepted (2026-11-25)

**Context:** MVP checkout uses Stripe Test Mode; prices appear on offers, cart, orders, and Payment Intents. Multi-currency would expand scope without assignment benefit.

**Decision:**

- **Single currency: EUR** for MVP.
- Offer prices, cart line totals, checkout grand total, **order records**, and **Stripe Payment Intents** use EUR.
- Frontend displays prices with **€** (formatting rules **OPEN**).
- **No** currency conversion, buyer currency selection, or multi-currency catalog in MVP.

**Money representation:**

- Store and compute amounts as **integer minor units** (e.g. euro **cents**).
- **No** floating-point arithmetic for money in domain or persistence layers.
- API contracts should expose minor units and currency code (`EUR`) explicitly (**format OPEN** in API design phase).

**Trade-offs:**

| Topic | Implication |
| --- | --- |
| Stripe | Amounts in Payment Intents use smallest currency unit (cents) |
| Order snapshots | Line prices frozen at checkout in minor units |
| Future multi-currency | Would need new ADR; schema may include `currency` column defaulting `EUR` |
| Display | Formatting/locale (€ before/after, separators) is presentation-only |