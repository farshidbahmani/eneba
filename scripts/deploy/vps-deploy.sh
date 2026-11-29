#!/usr/bin/env bash
# Safe production deploy on the Hetzner VPS (git pull + compose build/up).
# Never overwrites `.env`, never prunes volumes, never runs seeds/fixtures.
set -euo pipefail

DEPLOY_DIR="${DEPLOY_DIR:-${VPS_DEPLOY_PATH:-$HOME/eneba-marketplace}}"
LOCK_FILE="${DEPLOY_DIR}/.deploy.lock"
LOG_DIR="${DEPLOY_DIR}/var/log/deployments"
GIT_REMOTE="${GIT_REMOTE:-origin}"
GIT_BRANCH="${GIT_BRANCH:-main}"
COMPOSE=(docker compose -f compose.yaml -f compose.prod.yaml)
DEPLOY_SHA="${DEPLOY_SHA:-}"

mkdir -p "$LOG_DIR"
LOG_FILE="${LOG_DIR}/deploy-$(date -u +%Y%m%dT%H%M%SZ).log"
exec > >(tee -a "$LOG_FILE") 2>&1

echo "=== Deploy started at $(date -u -Iseconds) ==="
echo "Deploy directory: ${DEPLOY_DIR}"

if [[ ! -d "${DEPLOY_DIR}/.git" ]]; then
  echo "ERROR: ${DEPLOY_DIR} is not a git checkout."
  exit 1
fi

if [[ ! -f "${DEPLOY_DIR}/.env" ]]; then
  echo "ERROR: missing ${DEPLOY_DIR}/.env — create it manually on the server (not from CI)."
  exit 1
fi

exec 9>"${LOCK_FILE}"
if ! flock -n 9; then
  echo "ERROR: another deployment holds the lock (${LOCK_FILE})."
  exit 1
fi

cd "${DEPLOY_DIR}"

PREVIOUS_SHA="$(git rev-parse HEAD)"
echo "Previous commit: ${PREVIOUS_SHA}"

git fetch "${GIT_REMOTE}" "${GIT_BRANCH}"

if [[ -n "${DEPLOY_SHA}" ]]; then
  git checkout --detach "${DEPLOY_SHA}"
  TARGET_SHA="${DEPLOY_SHA}"
else
  git checkout "${GIT_BRANCH}"
  git merge --ff-only "${GIT_REMOTE}/${GIT_BRANCH}"
  TARGET_SHA="$(git rev-parse HEAD)"
fi

echo "Target commit: ${TARGET_SHA}"
echo "${TARGET_SHA}" > "${DEPLOY_DIR}/.deploy-current-sha"
echo "${PREVIOUS_SHA}" > "${DEPLOY_DIR}/.deploy-previous-sha"

export DOCKER_BUILDKIT=1
export COMPOSE_DOCKER_CLI_BUILD=1

echo "Building images…"
"${COMPOSE[@]}" build

echo "Running Doctrine migrations (one-off admin container)…"
if ! "${COMPOSE[@]}" run --rm --no-deps admin \
  php /workspace/admin/bin/console doctrine:migrations:migrate --no-interaction; then
  echo "ERROR: migration failed — rolling git checkout back to ${PREVIOUS_SHA}"
  git checkout "${GIT_BRANCH}" 2>/dev/null || git checkout "${PREVIOUS_SHA}"
  exit 1
fi

echo "Recreating application containers (volumes preserved)…"
"${COMPOSE[@]}" up -d --remove-orphans

DEPLOY_PUBLIC_URL="${DEPLOY_PUBLIC_URL:-}" \
DEPLOY_LOCAL_URL="${DEPLOY_LOCAL_URL:-http://127.0.0.1}" \
  bash "${DEPLOY_DIR}/scripts/deploy/verify-deployment.sh"

echo "=== Deploy succeeded at $(date -u -Iseconds) ==="
echo "Log file: ${LOG_FILE}"