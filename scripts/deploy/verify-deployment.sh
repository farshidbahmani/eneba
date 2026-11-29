#!/usr/bin/env bash
set -euo pipefail

DEPLOY_PUBLIC_URL="${DEPLOY_PUBLIC_URL:-}"
DEPLOY_LOCAL_URL="${DEPLOY_LOCAL_URL:-http://127.0.0.1}"
CURL_TIMEOUT="${CURL_TIMEOUT:-30}"

curl_ok() {
  local url="$1"
  local extra_args=("${@:2}")
  curl --fail --silent --show-error --max-time "${CURL_TIMEOUT}" "${extra_args[@]}" "$url" >/dev/null
}

echo "Waiting for containers to settle…"
sleep 5

docker compose -f compose.yaml -f compose.prod.yaml ps

if curl_ok "${DEPLOY_LOCAL_URL}/api/v1/health/ready"; then
  echo "Readiness (local): OK"
else
  echo "ERROR: readiness probe failed at ${DEPLOY_LOCAL_URL}/api/v1/health/ready"
  exit 1
fi

if curl_ok "${DEPLOY_LOCAL_URL}/api/v1/storefront/shell"; then
  echo "Storefront shell (local): OK"
else
  echo "ERROR: GET /api/v1/storefront/shell failed"
  exit 1
fi

if [[ -n "${DEPLOY_PUBLIC_URL}" ]]; then
  if curl_ok "${DEPLOY_PUBLIC_URL}/api/v1/health/live"; then
    echo "Liveness (public): OK"
  else
    echo "ERROR: public liveness failed at ${DEPLOY_PUBLIC_URL}/api/v1/health/live"
    exit 1
  fi

  if curl_ok "${DEPLOY_PUBLIC_URL}/api/v1/storefront/shell"; then
    echo "Storefront shell (public): OK"
  else
    echo "ERROR: public storefront shell failed"
    exit 1
  fi
else
  echo "DEPLOY_PUBLIC_URL not set — skipped public HTTPS checks."
fi