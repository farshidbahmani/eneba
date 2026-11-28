# Stripe webhook idempotency (persistent event log)

**Status:** accepted (2026-11-25)  
**Phase:** 3 NFR (security / reliability)

**Context:** Webhook mapping ADR-0033; terminal state immutability ADR-0028.

**Decision — model:** **Option A**

- **Verify Stripe signature** before **any** persist or process; **never** persist invalid signatures.
- Table (or equivalent) with **unique constraint** on Stripe **event id** (`evt_…`).
- Store: event id, event **type**, Payment Intent id when present, **processing status**, timestamps.
- **Duplicate** event id → **HTTP 200**; **no** side effects.
- Durable across **restarts** and **multiple instances**; **no** in-memory idempotency source of truth.

**Decision — processing integrity:**

- Do **not** mark event **successfully processed** until required **business effects** complete.
- Failed valid events: retain durable state for **safe retries/recovery**.
- **Terminal order rules** unchanged: never **downgrade** terminal orders from stale/duplicate events.

**Decision — business-level idempotency:**

Independently idempotent:

- Key **allocation**
- Reservation **release**
- Refund **initiation**

(even if different event ids could target same operation)

**OPEN:**

- Handler transaction boundaries
- Retry policy
- Processing status enum / transitions
- Poison-message handling

**Trade-offs:**

| Topic | Implication |
| --- | --- |
| Event log | Audit trail + idempotency |
| 200 on duplicate | Stripe stops retry storm |
| Process-before-mark-success | Risk partial failure; needs recovery states |