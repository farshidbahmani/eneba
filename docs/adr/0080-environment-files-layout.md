# Environment files layout

**Status:** accepted (2026-11-25)  
**Phase:** 5 Infrastructure

**Context:** Secrets ADR-0047; repo layout ADR-0077; Compose ADR-0066; GHCR deploy ADR-0069; same-origin ADR-0040.

**Decision — pattern:** **V3** — separate **infrastructure** and **application** env files; **no root-level `.env`**.

---

## Infrastructure / Docker Compose

| File | Status |
| --- | --- |
| **`infra/.env.example`** | **Committed** — Compose interpolation variables and **documented placeholders** |
| **`infra/.env`** | **Local, gitignored** — copied from example |

- Includes **infrastructure** configuration: database, Redis, RabbitMQ, **image tags**, and other Compose-related settings.
- **Production** values injected securely on **VPS deployment environment**, **not committed** (ADR-0047).

## Backend / Symfony

| File | Status |
| --- | --- |
| **`backend/.env`** | **Committed** — Symfony defaults and **non-secret** configuration where appropriate |
| **`backend/.env.local`** | **Local, gitignored** — development secrets and overrides |
| **`backend/.env.example`** | **Committed** — template documenting **required** application variables |

- **Production secrets** injected at **runtime**, **never** baked into PHP image (ADR-0069).

## Frontend / Vite

- Frontend env configuration **separate** (e.g. `frontend/.env`, `frontend/.env.example`, `frontend/.env.local` — exact names **OPEN**).
- Only explicitly **public `VITE_*`** variables exposed to the browser.
- **Never** credentials, private API keys, or backend secrets in frontend env.
- **API base URL** with same-origin architecture — **OPEN** (may be unnecessary).

---

## General rules

- **Do not** create or use a **repository root** `.env`.
- **Gitignore** all real local env files (not `.env.example` templates).
- **`.env.example`** files contain **no real secrets**.
- **README** (or docs) MUST document how developers **create and populate** each local env file.
- **Avoid duplicating secret values** unnecessarily across files (single source of truth per concern **OPEN** at implementation).

**Related:** [ADR-0077](./0077-repository-layout-infra-backend-frontend.md), [ADR-0047](./0047-secrets-management.md).

**OPEN:**

- Complete **variable inventory** per file
- Production injection mechanism (VPS env file path, systemd, GitHub Actions deploy secrets)
- How Compose passes vars into PHP-FPM vs Symfony reading `backend/.env.local` in dev
- CI secrets mapping (GitHub Actions → Compose test job)
- Whether `infra/.env` and `backend/.env.local` overlap on `DATABASE_URL` — dedup strategy
- Frontend env file naming convention

**Trade-offs:**

| Topic | Implication |
| --- | --- |
| No root `.env` | Clear ownership: infra vs apps |
| Symfony `.env.local` | Standard Symfony practice |
| Split Vite env | Prevents accidental secret leak to bundle |