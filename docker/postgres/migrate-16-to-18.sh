#!/usr/bin/env bash
# One-time major upgrade: PostgreSQL 16 Docker volume -> PostgreSQL 18 new volume.
# Does NOT run docker compose down -v.
set -euo pipefail

PROJECT_NAME="${PROJECT_NAME:-eneba-marketplace}"
DB_NAME="${POSTGRES_DB:-eneba}"
DB_USER="${POSTGRES_USER:-eneba_user}"
DB_PASSWORD="${POSTGRES_PASSWORD:-EnebaPass123}"

OLD_VOLUME="${PROJECT_NAME}_postgres_data"
NEW_VOLUME="${PROJECT_NAME}_postgres_data_v18"
ROOT="$(cd "$(dirname "$0")/../.." && pwd)"
BACKUP_DIR="${ROOT}/var/backups"
DUMP_FILE="${BACKUP_DIR}/pg16-to-18-$(date +%Y%m%d-%H%M%S).dump"

mkdir -p "${BACKUP_DIR}"

cd "${ROOT}"
docker compose stop backend admin backend-worker nginx frontend postgres 2>/dev/null || true

docker volume inspect "${OLD_VOLUME}" >/dev/null

wait_pg() {
  local c=$1 u=$2 d=$3
  for _ in $(seq 1 45); do
    if docker exec "${c}" pg_isready -U "${u}" -d "${d}" >/dev/null 2>&1; then
      return 0
    fi
    sleep 2
  done
  return 1
}

docker rm -f "${PROJECT_NAME}-pg16-migrate" 2>/dev/null || true
docker run -d --name "${PROJECT_NAME}-pg16-migrate" \
  -v "${OLD_VOLUME}:/var/lib/postgresql/data" \
  -e POSTGRES_PASSWORD="${DB_PASSWORD}" \
  postgres:16-alpine

wait_pg "${PROJECT_NAME}-pg16-migrate" "${DB_USER}" "${DB_NAME}"
docker exec "${PROJECT_NAME}-pg16-migrate" pg_dump -U "${DB_USER}" -d "${DB_NAME}" -Fc -f /tmp/migrate.dump
docker cp "${PROJECT_NAME}-pg16-migrate:/tmp/migrate.dump" "${DUMP_FILE}"
docker rm -f "${PROJECT_NAME}-pg16-migrate"

docker volume inspect "${NEW_VOLUME}" >/dev/null 2>&1 || docker volume create "${NEW_VOLUME}"

docker rm -f "${PROJECT_NAME}-pg18-migrate" 2>/dev/null || true
docker run -d --name "${PROJECT_NAME}-pg18-migrate" \
  -v "${NEW_VOLUME}:/var/lib/postgresql/data" \
  -e POSTGRES_USER="${DB_USER}" \
  -e POSTGRES_PASSWORD="${DB_PASSWORD}" \
  -e POSTGRES_DB="${DB_NAME}" \
  postgres:18-alpine

wait_pg "${PROJECT_NAME}-pg18-migrate" "${DB_USER}" "${DB_NAME}"
docker cp "${DUMP_FILE}" "${PROJECT_NAME}-pg18-migrate:/tmp/migrate.dump"
docker exec "${PROJECT_NAME}-pg18-migrate" pg_restore -U "${DB_USER}" -d "${DB_NAME}" --no-owner --no-acl /tmp/migrate.dump 2>&1 | while read -r line; do
  case "$line" in
    *ERROR*) echo "WARNING: $line" >&2 ;;
    *) echo "$line" ;;
  esac
done
docker rm -f "${PROJECT_NAME}-pg18-migrate"

echo "Done. Dump: ${DUMP_FILE}"
echo "PG16 volume: ${OLD_VOLUME} (backup)"
echo "PG18 volume: ${NEW_VOLUME} (active)"
echo "Run: docker compose up -d --build"