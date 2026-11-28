# Seed volume and demo fixture targets

**Status:** superseded for operations ([ADR-0205](./0205-no-automatic-catalog-seeds.md)); PHPUnit fixture targets only

**Context:** Assignment requires multi-offer product pages, filters, search acceptance titles, homepage blocks, and deep inventory/payment testing. Fixtures are the only catalog source (ADR-0002).

**Decision — confirmed seed targets (not final DB/inventory architecture):**

| Dimension | Target |
| --- | --- |
| **Products** | **30** game-key product variants |
| **Offers (showcase)** | **≥ 3** competing seller offers on **≥ 8** showcase products, including **all five** search acceptance titles (ADR-0012) |
| **Offers (other)** | **≥ 2** offers on every non-showcase product |
| **Keys (race-test offer)** | **20** keys on **one designated** offer |
| **Keys (other offers)** | **3–5** keys per offer |
| **Catalog variety** | Seeds cover platforms, regions, genres, prices, sellers, and deal flags needed for filters (ADR-0011) and homepage blocks (ADR-0010, ADR-0014) |

**Decision — concurrency acceptance scenario (integration test):**

- **30 concurrent** purchase attempts against the **race-test offer** (20 keys available).
- **Exactly 20** succeed; **10** fail due to **insufficient stock**.
- **No** key allocated more than once.
- Stock **never** negative.

**OPEN:**

- Which product/offer ID is the race-test fixture (named in test suite when implemented)
- Exact seller count and product title list beyond the five search names
- Homepage best-seller ranking metric

**Note:** These targets define **demo and test data** only; allocation/reservation implementation remains Phase 2.