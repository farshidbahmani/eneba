# Cart line quantity and allocation guarantees

**Status:** accepted (2026-11-25)

**Context:** Checkout must support multiple products in one order (assignment). Digital delivery requires one unique **digital key** per purchased unit. The team prioritizes transactional consistency and concurrent purchase safety.

**Decision:**

- Each cart **line** references one **Offer** with **quantity 1–5**.
- Quantity cannot exceed that offer’s **available stock** at validation time.
- Each purchased unit receives **one unique** digital key from that offer’s inventory pool.
- The system must **never** allocate the same key to more than one order, including under **concurrent** requests.
- Product discovery must treat **insufficient stock**, **stock changes between add-to-cart and checkout**, and **concurrent purchases** as explicit scenarios (behavior **OPEN** until inventory lifecycle design).

**Trade-offs:**

| Topic | Implication |
| --- | --- |
| Multi-qty lines | Allocation is N distinct key rows per line; failure mid-allocation must not leak keys or leave partial inconsistent order state |
| Cap at 5 | Limits concurrency test surface and cart abuse; may differ from real Eneba (acceptable for assignment) |
| Stock vs reservation | Without an agreed reservation model, “available stock” at add-to-cart may differ at payment — **OPEN** (see inventory lifecycle) |
| Cart validation | Server must re-validate quantity and stock on checkout; frontend display is not authoritative |
| Testing | Integration tests for same-offer concurrent checkouts and qty>1 lines are high priority |

**OPEN (explicitly deferred):** reservation TTL, cart hold semantics, rollback on payment failure, optimistic vs pessimistic locking — Phase 2 inventory discovery.