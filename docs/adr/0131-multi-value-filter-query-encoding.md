# Multi-value store filter query encoding

**Status:** accepted (2026-11-25)  
**Phase:** 6 Specifications

**Context:** Store filters ADR-0117; OpenAPI ADR-0083.

**Decision — pattern:** **MV-1** — **repeated query parameters**.

**Example:**

`GET /api/v1/products?genre=action&genre=rpg&platform=pc&platform=ps5`

---

## Parameters

Applies to **`platform`**, **`region`**, **`genre`** on **`GET /api/v1/products`**.

## OpenAPI

- Define as **array** parameters with **`style: form`** and **`explode: true`**.

## Semantics

- Multiple values **within one filter** → **OR**.
- **Different filter dimensions** → **AND** (with price bounds and sort per ADR-0117).

## Implementation

- Parse and validate as **arrays** in the Symfony API layer.
- **Single-value** requests remain valid (one repetition).

## Forbidden in MVP

- **Comma-separated** encoding.
- **Multiple** accepted serialization formats.

**Related:** [ADR-0117](./0117-store-listing-query-parameters.md).