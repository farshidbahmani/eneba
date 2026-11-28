#!/usr/bin/env bash
# Create an admin panel user (wraps Symfony app:admin:create-user).
set -euo pipefail

ADMIN_ROOT="$(cd "$(dirname "$0")/.." && pwd)"
EMAIL=""
ROLE="ROLE_SUPER_ADMIN"
PASSWORD=""

usage() {
  echo "Usage: $0 --email=USER@example.test [--role=ROLE_SUPER_ADMIN] [--password=SECRET]"
  echo "  Or set ADMIN_BOOTSTRAP_PASSWORD and pass --email only."
  exit 1
}

for arg in "$@"; do
  case "$arg" in
    --email=*) EMAIL="${arg#*=}" ;;
    --role=*) ROLE="${arg#*=}" ;;
    --password=*) PASSWORD="${arg#*=}" ;;
    -h|--help) usage ;;
    *) echo "Unknown option: $arg" >&2; usage ;;
  esac
done

if [[ -z "$EMAIL" ]]; then
  echo "Missing --email" >&2
  usage
fi

if [[ -z "$PASSWORD" && -n "${ADMIN_BOOTSTRAP_PASSWORD:-}" ]]; then
  PASSWORD="$ADMIN_BOOTSTRAP_PASSWORD"
fi

cd "$ADMIN_ROOT"
ARGS=(bin/console app:admin:create-user "--email=$EMAIL" "--role=$ROLE")
if [[ -n "$PASSWORD" ]]; then
  ARGS+=("--password=$PASSWORD")
fi

exec php "${ARGS[@]}"