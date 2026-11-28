# Repository layout: backend, frontend, infra

**Status:** accepted (2026-11-25)  
**Phase:** 5 Infrastructure

**Context:** Symfony `src/` layout ADR-0059; Compose and GHCR ADR-0069; CI ADR-0067.

**Decision — pattern:** **F2** — **`infra/`** at repository root; **`backend/`** and **`frontend/`** as sibling application directories.

---

## Directory layout

| Path | Purpose |
| --- | --- |
| **`backend/`** | Symfony application (PSR-4 `App\` under `backend/src/` per ADR-0059) |
| **`frontend/`** | React + TypeScript + Vite application |
| **`infra/docker/php/`** | PHP multi-stage Dockerfile and related build config |
| **`infra/docker/nginx/`** | Nginx Dockerfile and Nginx configuration |
| **`infra/docker-compose.yml`** | Local development infrastructure (ADR-0066) |
| **`infra/docker-compose.prod.yml`** | Production Compose overrides (ADR-0068) |
| **`.github/workflows/`** | GitHub Actions at **repository root** |

**Decision — separation:**

- Application **source code** stays separate from **infrastructure and deployment** configuration.

**Decision — build contexts:**

- Docker **build contexts** and **Compose paths** MUST work from the **repository root** (or documented cwd with equivalent relative paths).
- CI **frontend build** (`npm run build`) MUST supply artifacts for the **Nginx image** per ADR-0069.

**Decision — naming:**

- Use these **exact** application directory names: **`backend/`** and **`frontend/`**.

**Related:** [ADR-0059](./0059-source-layout.md), [ADR-0069](./0069-docker-images-ghcr-compose-layout.md).

**OPEN:**

- Additional `infra/` subpaths (env templates, deploy scripts, cert mount samples)
- Backend `public/` vs nginx-only static split
- Compose project name and service name conventions (`php` service for migrate one-off ADR-0070)
- Vite config paths proxying to Nginx from host
- Whether `docker compose` default cwd is repo root with `-f infra/...` documented in README

**Trade-offs:**

| Topic | Implication |
| --- | --- |
| `infra/` central | One place for VPS and dev deploy files |
| Root workflows | Standard GitHub Actions layout |
| Sibling apps | Clear boundaries for GHCR PHP vs Nginx builds |