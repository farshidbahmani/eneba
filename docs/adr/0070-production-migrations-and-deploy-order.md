# Production migrations and deploy sequence

**Status:** accepted (2026-11-25)  
**Phase:** 5 Infrastructure

**Context:** GHCR pull-only deploy ADR-0069; VPS Compose ADR-0068; seed-only catalog ADR-0002; CI must not touch prod DB ADR-0067/0069.

**Decision — migration mechanism:** **M1** — **one-off migration runner** container from the **exact new PHP image** tag being deployed.

**Forbidden:**

- **Never** run migrations automatically in **PHP-FPM** or **Messenger worker** entrypoints.
- **CI must not** connect to the **production** database to execute migrations (ADR-0067).

---

## Production deployment sequence

1. **Pull** approved **immutable GHCR** image tags (commit SHA — ADR-0069).
2. **Verify** database connectivity and **migration status** (exact commands/health checks **OPEN**).
3. Run Doctrine migrations **exactly once** via one-off PHP container, e.g.  
   `docker compose -f infra/docker-compose.yml -f infra/docker-compose.prod.yml run --rm php bin/console doctrine:migrations:migrate --no-interaction`  
   (from repository root on VPS; service name **OPEN** at implementation — [ADR-0077](./0077-repository-layout-infra-backend-frontend.md).)
4. If migration **fails** → **stop deployment**; **do not** switch application traffic to the new version.
5. After **successful** migration → deploy new **PHP-FPM**, **Nginx**, and **required worker** images.
6. **Verify application health** before treating deploy as successful (health endpoints/checks **OPEN**).

**Decision — concurrency:**

- Migration execution **serialized** — **never** allow multiple deployment processes to run migrations **concurrently** (deploy lock mechanism **OPEN**).

**Decision — schema evolution:**

- Use **backward-compatible Expand/Contract** migration practices where necessary so the **currently running** version is not broken during rollout (single-instance MVP still benefits from safe ordering).

**Decision — observability:**

- Migration and deployment steps **logged** and retained for troubleshooting (log sink **OPEN**).

**Decision — catalog seed (production):**

- **NEVER automatic** in production.
- Seed/fixture loading **only** via an **explicitly documented, manually triggered** one-off command when intentionally needed (ADR-0002).
- **Never** part of normal deployment pipeline.

---

## Related

- [ADR-0069](./0069-docker-images-ghcr-compose-layout.md)
- [ADR-0068](./0068-production-vps-compose-deployment.md)
- [ADR-0002](./0002-catalog-via-seed-data.md)

**OPEN:**

- Deploy trigger: hybrid publish + manual VPS — [ADR-0082](./0082-deploy-trigger-hybrid-ghcr.md) (approval gates/staging **OPEN**)
- Exact **zero-downtime** requirements and blue/green needs
- Deploy automation location (GitHub Action SSH vs manual runbook on VPS)
- Migration status verification API/command
- Health probe network exposure (implementation: [ADR-0073](./0073-health-endpoints-live-ready.md))
- Rollback: image tag revert vs migration down policy (**down migrations OPEN**)
- Expand/contract playbook in `docs/`

**Trade-offs:**

| Topic | Implication |
| --- | --- |
| One-off migrate | Clear failure boundary; requires deploy discipline |
| No CI → prod DB | Smaller secret exposure; migrations only on VPS |
| No auto-seed | Safer prod; operators run seeds deliberately |
| Serialized migrations | Prevents race; needs deploy mutex in team process |