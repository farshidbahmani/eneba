# Docker Compose (full stack)

From the repository root:

```bash
docker compose up -d --build
```

PHP **8.4** (FPM) is used for `backend`, `admin`, and `backend-worker` (see `docker/php/Dockerfile`).

## URLs

| Service | URL |
| --- | --- |
| Storefront (Vite via Nginx) | http://localhost |
| Admin | http://localhost/admin/ |
| Mailpit UI | http://localhost:8025 (enable port mapping in `compose.override.yaml` if needed) |
| RabbitMQ management | internal only by default |

## Workers

`backend-worker` runs:

`messenger:consume webhooks mail reservations scheduler_default`

with restart policy `unless-stopped` (new container every hour via `--time-limit=3600`).

## Preserve existing PostgreSQL data

**Option A — keep using host Postgres:** create `compose.override.yaml`:

```yaml
services:
  postgres:
    profiles: ["disabled"]
  backend:
    extra_hosts:
      - "host.docker.internal:host-gateway"
    environment:
      DATABASE_URL: postgresql://eneba_user:YOUR_PASSWORD@host.docker.internal:5432/eneba?serverVersion=18
  admin:
    extra_hosts:
      - "host.docker.internal:host-gateway"
    environment:
      DATABASE_URL: postgresql://eneba_user:YOUR_PASSWORD@host.docker.internal:5432/eneba?serverVersion=18
```

Start with: `docker compose up -d --build` (omit `postgres` via profile or scale postgres to 0).

**Option B — Docker volume:** Compose uses `postgres:18-alpine` and volume `postgres_data_v18`. Migrations run forward-only on backend start; no seeds or resets.

### Upgrading from PostgreSQL 16 (existing Docker volume)

PostgreSQL 18 cannot mount the PG16 data directory. Keep the old volume as backup and copy data with `pg_dump` / `pg_restore`:

1. Do **not** run `docker compose down -v`.
2. From the repo root, run `docker/postgres/migrate-16-to-18.ps1` (Windows) or `docker/postgres/migrate-16-to-18.sh` (Linux/macOS). This leaves `eneba-marketplace_postgres_data` untouched and fills `eneba-marketplace_postgres_data_v18`.
3. `docker compose up -d --build` and verify apps connect (`serverVersion=18` in `DATABASE_URL`).

See [postgresql-18-migration.md](postgresql-18-migration.md) for rollback and verification.

## Media files

`./var/media` is bind-mounted into backend and admin.