# CI/CD and Hetzner VPS deployment

This guide covers GitHub Actions **CI** (every pull request and push to `main`) and **CD** (automatic deploy to the Hetzner VPS after a green `main` build).

Pipelines follow [ADR-0067](../adr/0067-ci-github-actions-compose.md), [ADR-0068](../adr/0068-production-vps-compose-deployment.md), [ADR-0070](../adr/0070-production-migrations-and-deploy-order.md), and [ADR-0073](../adr/0073-health-endpoints-live-ready.md).

---

## Repository artifacts

| Path | Purpose |
| --- | --- |
| [`.github/workflows/ci.yml`](../../.github/workflows/ci.yml) | Parallel CI jobs (audit, quality, PHPUnit, frontend, Docker) |
| [`.github/workflows/cd.yml`](../../.github/workflows/cd.yml) | SSH deploy after successful CI on `main` |
| [`compose.prod.yaml`](../../compose.prod.yaml) | Production Compose overlay (`RUN_MIGRATIONS=0`, `APP_ENV=prod`, Mailpit disabled) |
| [`compose.ci.yaml`](../../compose.ci.yaml) | CI overlay (no Mailpit host ports; no entrypoint migrations) |
| [`scripts/ci/backend-quality.sh`](../../scripts/ci/backend-quality.sh) | Symfony lint + PHP syntax |
| [`scripts/deploy/vps-deploy.sh`](../../scripts/deploy/vps-deploy.sh) | Git pull, build, migrate, `up -d`, verify |
| [`scripts/deploy/verify-deployment.sh`](../../scripts/deploy/verify-deployment.sh) | Health + storefront probes |
| [`scripts/deploy/vps-rollback.sh`](../../scripts/deploy/vps-rollback.sh) | Redeploy previous recorded SHA |

---

## Required GitHub Secrets

Configure in **Settings → Secrets and variables → Actions** (and optionally a **production** environment with required reviewers).

| Secret | Required | Description |
| --- | --- | --- |
| `VPS_SSH_PRIVATE_KEY` | **Yes** | PEM private key for the deploy user (no passphrase recommended for automation) |
| `VPS_HOST` | **Yes** | VPS hostname or IP (e.g. `123.45.67.89`) |
| `VPS_USER` | **Yes** | SSH user with Docker and git access |
| `VPS_DEPLOY_PATH` | **Yes** | Absolute path to the git checkout (e.g. `/home/deploy/eneba-marketplace`) |
| `DEPLOY_PUBLIC_URL` | **Yes** | Public site origin for HTTPS checks (e.g. `https://shop.example.com`, no trailing slash) |
| `VPS_SSH_PORT` | No | SSH port (default `22`) |

**Never** store production database passwords, Stripe keys, or `APP_SECRET` in GitHub Secrets for this pipeline — they belong only in the server **`.env`**, which deploy **never overwrites**.

---

## VPS prerequisites

1. **OS packages:** Docker Engine + Docker Compose plugin, `git`, `curl`, `flock` (util-linux).
2. **Deploy user:** member of the `docker` group; SSH key login (password auth disabled recommended).
3. **Git clone:** one-time `git clone` of this repo into `VPS_DEPLOY_PATH`.
4. **Production `.env`:** copy from [`.env.docker.example`](../../.env.docker.example), fill real secrets, set `APP_ENV=prod`, production `MAILER_DSN`, Stripe keys, strong passwords, and public URLs (`CANONICAL_APP_URL`, `FRONTEND_BASE_URL`).
5. **First boot (manual once):**
   ```bash
   cd "$VPS_DEPLOY_PATH"
   docker compose -f compose.yaml -f compose.prod.yaml up -d --build
   docker compose -f compose.yaml -f compose.prod.yaml run --rm admin \
     php /workspace/admin/bin/console doctrine:migrations:migrate --no-interaction
   ```
6. **Firewall:** allow **80/443** only. Do **not** publish PostgreSQL, Redis, or RabbitMQ to the internet (default root compose already keeps them internal).
7. **TLS:** terminate HTTPS at your edge (Nginx on host, Caddy, or Cloudflare) proxying to container port **80**.

---

## How CI works

Triggered on **pull_request** and **push** to `main`. Jobs run in parallel; any failure fails the workflow.

| Job | What it does |
| --- | --- |
| gitleaks | Secret scan (ADR-0048 **S3**) |
| backend-audit / frontend-audit | `composer audit` / `npm audit --audit-level=high` (**S1**, **S2**) |
| backend-quality | `composer validate`, Symfony `lint:*`, PHP syntax on `src/` |
| backend-phpunit | PostgreSQL 18 service + `php bin/phpunit` (**S4**) |
| frontend | `npm ci`, `lint`, `typecheck`, `vitest run`, `build` |
| docker | `docker compose config` (base, ci, prod) + `docker compose build` |

Blocking gates match [ADR-0048](../adr/0048-ci-security-gates.md) **S1–S4** plus frontend quality from [ADR-0067](../adr/0067-ci-github-actions-compose.md).

---

## How automatic CD works

1. A **push to `main`** runs **CI**.
2. When CI completes **successfully**, [`cd.yml`](../../.github/workflows/cd.yml) runs (via `workflow_run`).
3. CD uses **SSH** + [`vps-deploy.sh`](../../scripts/deploy/vps-deploy.sh):
   - **Deploy lock** via `flock` on `${VPS_DEPLOY_PATH}/.deploy.lock` (no concurrent deploys).
   - `git fetch` + fast-forward `main` (or `DEPLOY_SHA` from the workflow).
   - **Does not** modify `.env`, **never** runs `docker compose down -v`, seeds, or fixtures.
   - `docker compose -f compose.yaml -f compose.prod.yaml build`
   - One-off **admin** migrations: `doctrine:migrations:migrate --no-interaction`
   - `docker compose up -d --remove-orphans`
   - **Verify:** local `GET /api/v1/health/ready`, `GET /api/v1/storefront/shell`; public `GET /api/v1/health/live` and shell when `DEPLOY_PUBLIC_URL` is set.
4. Remote output is stored in GitHub **Artifacts** (`deployment-log-<sha>`) and server logs under `var/log/deployments/` on the VPS.

If migrations fail, deploy aborts and git is checked out back to the pre-deploy commit (containers are **not** automatically reverted — use [rollback](#rollback) if needed).

---

## Manual deployment

On the VPS:

```bash
cd /path/to/eneba-marketplace
export DEPLOY_PUBLIC_URL=https://your-domain.example
bash scripts/deploy/vps-deploy.sh
```

Deploy a specific commit:

```bash
DEPLOY_SHA=abc1234 bash scripts/deploy/vps-deploy.sh
```

---

## Logs and troubleshooting

| Symptom | Where to look |
| --- | --- |
| CI failure on GitHub | Actions tab → failed job log |
| CD SSH/auth failure | CD job log; verify `VPS_*` secrets and `known_hosts` |
| Deploy lock held | Another deploy running, or stale lock — inspect `.deploy.lock` on VPS |
| Migration failure | CD log; fix migration locally, re-run CI, push fix |
| Readiness 503 | `docker compose logs backend postgres redis rabbitmq` |
| Public check fails | TLS/DNS proxy to port 80; `DEPLOY_PUBLIC_URL` must match cert |

**VPS deployment logs:** `var/log/deployments/deploy-*.log`

**Container logs:**

```bash
docker compose -f compose.yaml -f compose.prod.yaml logs -f nginx backend backend-worker
```

---

## Rollback

After a successful deploy, `vps-deploy.sh` records:

- `.deploy-previous-sha` — commit before last deploy
- `.deploy-current-sha` — commit last deployed

Rollback to the previous commit:

```bash
bash scripts/deploy/vps-rollback.sh
```

Or pin an older known-good SHA:

```bash
DEPLOY_SHA=<full-sha> bash scripts/deploy/vps-deploy.sh
```

**Note:** Doctrine **down** migrations are not automated; rolling back code does not reverse schema changes. Prefer forward-fix migrations.

---

## Activating automatic deployment (checklist)

1. Add all [required GitHub Secrets](#required-github-secrets).
2. Complete [VPS prerequisites](#vps-prerequisites) and confirm the app is healthy manually.
3. Add the deploy user’s **public** SSH key to `~/.ssh/authorized_keys` on the VPS; put the matching **private** key in `VPS_SSH_PRIVATE_KEY`.
4. (Recommended) Create a GitHub **environment** named `production` and attach `cd.yml` approval rules if desired.
5. Merge to `main` — CI runs first; CD runs automatically when CI is green.
6. Confirm CD in **Actions → CD** and on-server log under `var/log/deployments/`.