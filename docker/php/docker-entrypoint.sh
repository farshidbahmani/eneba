#!/bin/sh
set -e

# Host bind mounts can replace vendor/ with junctions to Windows paths that do not
# exist inside the Linux container. Reinstall path-repo packages when the link is broken.
ensure_marketplace_persistence_vendor() {
    for app_dir in /workspace/backend /workspace/admin; do
        [ -f "${app_dir}/composer.json" ] || continue

        persistence_marker="${app_dir}/vendor/marketplace/persistence/src/Inventory/DigitalKeyEncryption.php"
        if [ -f "${persistence_marker}" ]; then
            continue
        fi

        echo "Reinstalling Composer dependencies in ${app_dir} (marketplace/persistence path package)..."
        (cd "${app_dir}" && composer install --no-interaction --prefer-dist --no-scripts)
    done
}

case "$1" in
    php-fpm|php)
        ensure_marketplace_persistence_vendor
        if [ "$1" = "php-fpm" ] && [ -n "${RUN_MIGRATIONS:-1}" ] && [ -f /workspace/admin/bin/console ]; then
            php /workspace/admin/bin/console doctrine:migrations:migrate --no-interaction --allow-no-migration || true
        fi
        ;;
esac

exec "$@"