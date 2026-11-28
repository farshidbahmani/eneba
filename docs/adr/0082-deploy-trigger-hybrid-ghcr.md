# Deploy trigger: hybrid GHCR publish and manual VPS rollout

**Status:** accepted (2026-11-25)  
**Phase:** 5 Infrastructure

**Context:** GHCR build ADR-0069; CI gates ADR-0048, ADR-0067; migration sequence ADR-0070; no CI→prod DB ADR-0070.

**Decision — pattern:** **D3 — Hybrid**

---

## CI / GitHub Actions (automatic on `main`)

- On every **successful merge to `main`**, GitHub Actions **builds** and **publishes** **immutable** Docker images to **GHCR** (ADR-0069).
- Tag images with **Git commit SHA**; **do not** rely on mutable tags such as **`latest`** for **production deployment**.
- **All mandatory blocking checks** (S1–S4 and frontend blocking jobs per ADR-0067) **must complete successfully** **before** publishing **deployable** images.

**OPEN:** GitHub **Environment approval** gates; separate **staging** environment.

## Production VPS (manual)

- Production deployment **initiated manually** by an **operator** on the VPS.
- Operator **explicitly selects** the **image tag / commit SHA** to deploy.
- Follow established sequence — [ADR-0070](./0070-production-migrations-and-deploy-order.md):
  1. Pull images
  2. Verify database / migration status
  3. One-off **Doctrine migrations** runner (new PHP image)
  4. Deploy application containers (PHP-FPM, Nginx, workers)
  5. Verify **readiness** (ADR-0073)

**Forbidden:**

- **Never** run **production migrations** automatically on **merge** or from **application container entrypoints** (ADR-0070).

**Decision — rollback:**

- **Preserve** previous image tags (GHCR history) so **rollback** can target a **known SHA**.

**Related:** [ADR-0069](./0069-docker-images-ghcr-compose-layout.md), [ADR-0070](./0070-production-migrations-and-deploy-order.md).

**OPEN:**

- Whether merge-to-`main` publish is a distinct workflow from PR CI or shared pipeline
- GHCR package permissions for fork PRs vs `main` branch
- Operator runbook format and deploy mutex
- Notification when new SHA is available to deploy
- Zero-downtime requirements (ADR-0070)

**Trade-offs:**

| Topic | Implication |
| --- | --- |
| Auto publish | Every green `main` has a deployable artifact |
| Manual VPS | Operator controls migrate + cutover |
| SHA-only deploy | Clear rollback target |
| No auto migrate | Safer prod DB; human on the loop |