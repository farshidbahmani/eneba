# Canonical application URL (`CANONICAL_APP_URL`)

**Status:** accepted (2026-11-25)  
**Phase:** 6 Specifications

**Context:** Problem `type` resolution ADR-0086; registry ADR-0139; env layout ADR-0080; production same-origin ADR-0040, ADR-0068.

**Decision — pattern:** **PO-1** — **`CANONICAL_APP_URL`** drives absolute Problem **`type`** URIs at runtime; OpenAPI uses a **documented placeholder** origin in examples.

---

## Environment variable

| Name | Rule |
| --- | --- |
| **`CANONICAL_APP_URL`** | **Required** in every deployed environment (dev, CI, prod) |

**Format:**

- Absolute URL **scheme + authority** only (no path, no query, no fragment).
- **No trailing slash** (e.g. `https://shop.example.com`, not `https://shop.example.com/`).
- **Production:** **HTTPS** (ADR-0045, ADR-0068 same-origin public surface).
- **Local dev / CI:** **MAY** use **`http://localhost:<port>`** when TLS is not terminated.

Document in **`backend/.env.example`** with a safe placeholder (e.g. `http://localhost:8080`).

## Symfony

- Bind **`CANONICAL_APP_URL`** to a **`canonical_app_url`** parameter (or equivalent service config).
- Problem **`type`** builder: **`canonical_app_url` + relative path** from ADR-0139 / module ADRs (e.g. `https://shop.example.com` + `/problems/discovery/invalid-query`).
- **Never** prefix with request **`Host`**, **`X-Forwarded-Host`**, or client-supplied origins unless they match configured canonical (prefer **ignore** and use config only).

## OpenAPI / acceptance criteria

- **Contract** documents **relative** `type` paths only (ADR-0086 **P3**).
- **Examples** that show an absolute `type` **MAY** use fixed placeholder **`https://api.example.test`** (not tied to deploy).
- **Do not** require bundling or Spectral to substitute real deploy domains.

**Related:** [ADR-0086](./0086-problem-details-type-uris.md), [ADR-0139](./0139-validation-problem-type-registry.md), [ADR-0080](./0080-environment-files-layout.md).