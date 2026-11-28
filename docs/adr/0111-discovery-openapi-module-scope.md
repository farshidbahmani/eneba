# Discovery OpenAPI module scope

**Status:** accepted (2026-11-25)  
**Phase:** 6 Specifications

**Context:** Modular OpenAPI ADR-0083; Discovery read ADR-0058; store/search/homepage ADRs 0098–0100; Catalog stub ADR-0105; Order module ADR-0110.

**Decision — pattern:** **D-Y** — **`docs/api/v1/discovery.yaml`** is the **sole** v1 module for **buyer-facing Discovery read** HTTP operations.

---

## Included in `discovery.yaml`

| Method | Path | ADR |
| --- | --- | --- |
| **GET** | `/api/v1/products` | ADR-0098 |
| **GET** | `/api/v1/products/{productId}` | ADR-0098 |
| **GET** | `/api/v1/search/products` | ADR-0099 |
| **GET** | `/api/v1/homepage` | ADR-0100 |

## Excluded (other modules)

- **Cart, checkout, orders** → `order.yaml` (ADR-0110)
- **Payment Intent** → `payment.yaml` (ADR-0109)
- **Identity / auth / CSRF** → `identity.yaml` (ADR-0103)
- **Health** → `meta.yaml` (ADR-0104)
- **Catalog / Inventory** stubs (no public HTTP) → `catalog.yaml`, `inventory.yaml`

## Rules

- Discovery owns **catalog browse**, **PDP**, **global search**, and **homepage aggregate** reads.
- **No** separate `search.yaml` or `homepage.yaml` in MVP.
- **Catalog** canonical **writes**; **Discovery** public **reads** (ADR-0050, ADR-0105).
- Module organization by **bounded-context ownership**, consistent with **O-Y** (ADR-0110).

**Pass 1 contract:** [ADR-0189](./0189-openapi-pass1-discovery-authoring.md) — `discovery.yaml` + `_components.yaml`.

**PDP response:** [ADR-0123](./0123-pdp-response-shape.md)

**Store list query params:** [ADR-0117](./0117-store-listing-query-parameters.md)

**Related:** [ADR-0083](./0083-modular-openapi-contract-first.md).