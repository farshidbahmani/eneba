#!/usr/bin/env bash
# Backend static analysis and Symfony lint gates (no tests).
set -euo pipefail

ROOT="$(cd "$(dirname "${BASH_SOURCE[0]}")/../.." && pwd)"

lint_php_tree() {
  local dir="$1"
  find "$dir" -name '*.php' -not -path '*/vendor/*' -print0 \
    | xargs -0 -r php -l
}

run_app_lints() {
  local app_dir="$1"
  cd "$app_dir"
  composer validate --strict --no-check-publish
  php bin/console lint:container --no-debug
  php bin/console lint:yaml config --parse-tags
  lint_php_tree src
}

cd "$ROOT/packages/persistence"
lint_php_tree src

run_app_lints "$ROOT/backend"

cd "$ROOT/admin"
composer validate --strict --no-check-publish
php bin/console lint:container --no-debug
php bin/console lint:yaml config --parse-tags
php bin/console lint:twig templates
lint_php_tree src

echo "Backend quality checks passed."