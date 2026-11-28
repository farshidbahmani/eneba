# Docker images, Compose layout, and GHCR deployment

**Status:** accepted (2026-11-25)  
**Phase:** 5 Infrastructure

**Context:** Local topology ADR-0066; CI Compose tests ADR-0067; production VPS ADR-0068; secrets ADR-0047.

**Decision — pattern:** **D1** — base + production override Compose files; **separate PHP-FPM and Nginx images**; **images built in CI and published to GHCR** (not built on the VPS).

---

## Compose layout

**`infra/docker-compose.yml` (development):**

- Services: PostgreSQL, PHP-FPM, Nginx, Mailpit, Redis, RabbitMQ (ADR-0066).
- **Messenger workers** behind Compose **`workers` profile** where appropriate (opt-in locally).
- **Local convenience:** PHP (and related) **source mounts** where practical; **Vite on host** — not in Compose.

**`infra/docker-compose.prod.yml` (production override):**

- Explicit production overrides layered on the base file (ADR-0068).
- **Exclude Mailpit**.
- **Production HTTPS** Nginx configuration.
- **Production environment** variable sets (values from deploy env, not Git).
- **Messenger worker** service(s) enabled as required production services (**exact service definitions OPEN**).

---

## Docker images

| Image | Contents |
| --- | --- |
| **PHP (multi-stage)** | Stage 1: Composer deps/build; stage 2: **PHP-FPM runtime** only — minimal, no unnecessary dev tools |
| **Nginx** | Production **React `dist/`** static assets + **production Nginx** config (SPA + `/api` proxy) |

- **Do not** combine PHP-FPM and Nginx in a single runtime image.
- **Secrets never** in images (ADR-0047).

---

## Build, tag, publish (GitHub Actions)

- **GitHub Actions** builds and tags **production** images.
- **Registry:** **GitHub Container Registry (GHCR)**.
- **Tags:** include **Git commit SHA**; **do not rely on `latest` alone** for deploy or rollback.
- **Frontend:** `npm run build` in CI **before** building the **Nginx** image (dist embedded in that image).
- **PHP image** built from repository backend context per multi-stage Dockerfile.

**Decision — deploy (VPS):**

- VPS **pulls** the **exact approved image tags** (SHA-based).
- Deploy with `docker compose -f infra/docker-compose.yml -f infra/docker-compose.prod.yml` (from repository root, or equivalent documented invocation — [ADR-0077](./0077-repository-layout-infra-backend-frontend.md)).
- **Do not build production images on the VPS.**

**Decision — CI fidelity:**

- CI MUST **test the same image artifacts** intended for deployment (build/push policy and test job wiring **OPEN** at implementation — e.g. build images in CI, run integration tests against those images or identical build recipe).

**Decision — rollback:**

- Production uses **immutable, traceable** image versions (SHA tags) to support **rollback** by redeploying a prior tag.

---

## Related

- [ADR-0066](./0066-local-docker-compose-topology.md) — dev services
- [ADR-0067](./0067-ci-github-actions-compose.md) — PR CI
- [ADR-0068](./0068-production-vps-compose-deployment.md) — VPS runtime

**OPEN:**

- Exact Messenger **worker** service definitions (command, queues, replicas)
- Worker **scaling** and resource limits policy
- GHCR package naming, visibility, and VPS registry auth
- How CI jobs reference built images vs rebuild-from-Dockerfile on runner
- Dev image tags vs prod tags; whether dev uses local `docker compose build`
- Nginx image: dist path, cache headers, asset fingerprinting
- PHP image: opcache, extensions list, non-root user
- `infra/docker-compose.prod.yml` vs env file conventions on VPS
- Promotion flow: auto GHCR publish on `main` merge; manual VPS deploy — [ADR-0082](./0082-deploy-trigger-hybrid-ghcr.md)
- Production deploy sequence — [ADR-0070](./0070-production-migrations-and-deploy-order.md)

**Trade-offs:**

| Topic | Implication |
| --- | --- |
| GHCR + SHA tags | Traceability; requires registry auth on VPS |
| Nginx image with dist | Atomic static+proxy deploy; rebuild on every frontend change |
| No VPS build | Faster deploys; CI is single build source of truth |
| CI tests prod images | Stronger fidelity; longer CI unless layered jobs |