# Payment success → fulfillment orchestration

**Status:** accepted (2026-11-25)  
**Phase:** 4 Architecture

**Decision — Option B:** **Order** owns fulfillment orchestration after verified payment.

**Flow:**

1. **Payment** (Interface/Infrastructure): verify signature; persist event ADR-0046; on `payment_intent.succeeded`, invoke **Order Application API** **once** per accepted event (duplicates no-op).
2. **Payment** **never** calls **Inventory** directly.
3. **Order** Application: owns lifecycle; checks terminal/`pending_payment` rules; decides if fulfillment may proceed (late/expired → `inventory_conflict` etc. per ADRs).
4. **Order** coordinates **Inventory** allocation **only** via **Inventory Application port**.
5. **Inventory** executes allocation invariants; does **not** change order status.
6. Allocation + order completion **idempotent** under retries.
7. If fulfillment fails after paid state, **Order** returns outcome so **Payment** can trigger **idempotent refund** (ADR-0027/0021).

**Excluded:**

- Saga / Shared orchestration service.

**OPEN:**

- Exact port method names (`ConfirmPaymentSucceeded`, etc.)
- Transaction boundaries spanning Order + Inventory in one DB TX
- Payment failure events → Order ports symmetry

**Trade-offs:**

| Topic | Implication |
| --- | --- |
| Order as brain | Single place for status transitions |
| Payment thin | Stripe + refund + event log |
| Return codes | Payment needs structured result from Order port |