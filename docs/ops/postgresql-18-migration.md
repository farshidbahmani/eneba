# PostgreSQL 16 → 18 (Docker)

## Summary

- **Server image:** `postgres:18-alpine` in root `compose.yaml`.
- **Active data volume:** `postgres_data_v18` → Docker name `eneba-marketplace_postgres_data_v18`.
- **PG16 backup:** volume `eneba-marketplace_postgres_data` is **not** removed or remounted after upgrade.

Doctrine `DATABASE_URL` must include `serverVersion=18` (set in Compose for backend, admin, and worker).

## Prerequisites

- Docker Compose v2.
- Existing PG16 stack stopped (migration script stops app services; it does not delete volumes).

## Migration steps

1. Pull images (optional): `docker pull postgres:16-alpine postgres:18-alpine`.
2. Run the migration script from the repository root:
   - **Windows:** `.\docker\postgres\migrate-16-to-18.ps1`
   - **Unix:** `bash docker/postgres/migrate-16-to-18.sh`
3. Confirm outputs:
   - Custom-format dump under `var/backups/pg16-to-18-*.dump`
   - `eneba-marketplace_postgres_data` still listed by `docker volume ls`
   - `eneba-marketplace_postgres_data_v18` populated
4. Start the stack: `docker compose up -d --build`.
5. Verify (see below).

The script uses **PostgreSQL 16** `pg_dump` from a temporary `postgres:16-alpine` container on the old volume and **PostgreSQL 18** `pg_restore` on the new volume. PHP app images install `postgresql-client-18` for manual DBA tasks.

## Rollback

1. Stop stack: `docker compose stop` (no `-v`).
2. Point `postgres` service volume back to the PG16 volume (temporary override), or restore PG16 compose image `postgres:16-alpine` and volume name `eneba-marketplace_postgres_data`.
3. Set `serverVersion=16` in `DATABASE_URL` until you migrate again.

The on-disk PG16 volume and `var/backups/*.dump` remain available.

## Verification checklist

| Check | Command |
| --- | --- |
| Postgres version | `docker compose exec postgres psql -U eneba_user -d eneba -c "SELECT version();"` |
| Doctrine migrations | `docker compose exec backend php bin/console doctrine:migrations:status` |
| Mapping | `docker compose exec backend php bin/console doctrine:mapping:info` |
| Worker | `docker compose ps backend-worker` |
| RabbitMQ | `docker compose logs backend-worker --tail=50` (no AMQP connection errors) |
| HTTP | Storefront http://localhost , Admin http://localhost:8080 |

Fresh installs (no `eneba-marketplace_postgres_data` volume) skip the migration script; `docker compose up -d` creates an empty PG18 cluster.