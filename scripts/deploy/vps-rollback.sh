#!/usr/bin/env bash
# Roll back to the previous deployed commit recorded by vps-deploy.sh (same migrate + verify flow).
set -euo pipefail

DEPLOY_DIR="${DEPLOY_DIR:-${VPS_DEPLOY_PATH:-$HOME/eneba-marketplace}}"
PREVIOUS_FILE="${DEPLOY_DIR}/.deploy-previous-sha"

if [[ ! -f "${PREVIOUS_FILE}" ]]; then
  echo "ERROR: no ${PREVIOUS_FILE} — cannot determine rollback target."
  exit 1
fi

ROLLBACK_SHA="$(tr -d '[:space:]' < "${PREVIOUS_FILE}")"
echo "Rolling back to ${ROLLBACK_SHA}"

DEPLOY_SHA="${ROLLBACK_SHA}" \
  DEPLOY_DIR="${DEPLOY_DIR}" \
  bash "${DEPLOY_DIR}/scripts/deploy/vps-deploy.sh"