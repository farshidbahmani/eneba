# Digital key reveal UX (API vs SPA)

**Status:** accepted (2026-11-25)  
**Phase:** 6 Specifications

**Context:** Key wire shape ADR-0159; order detail ADR-0158; key access ADR-0006; encryption ADR-0036.

**Decision — pattern:** **KR-3** — **full plaintext in API**; **masking in SPA** until explicit user action.

---

## API (`GET /api/v1/orders/{orderId}`)

- When **`status`** is **`fulfilled`**, return **`keys: string[]`** with **decrypted plaintext** codes (ADR-0159).
- **No** masked or partial key values on the wire.
- **No** separate reveal endpoint in MVP.

## SPA (buyer UI)

- **MUST** **hide** key values by default (e.g. obfuscated/masked display).
- Show **full** key text **only** after an **explicit** user action (e.g. “Reveal key”).
- Masking is **presentation only**; do not rely on client storage as a security boundary (authorization remains server-side).

## Out of scope (MVP)

- Server-side masked responses (**KR-2**).
- Re-authentication before reveal (**OPEN** future hardening).

**Related:** [ADR-0159](./0159-order-line-digital-keys-wire-shape.md), [ADR-0006](./0006-order-history-and-key-access.md).