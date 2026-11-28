# Shared PHP-FPM image for backend and admin (Symfony 7.2, PHP 8.4+, PostgreSQL, AMQP Messenger).
FROM php:8.4-fpm-bookworm

ENV COMPOSER_ALLOW_SUPERUSER=1 \
    COMPOSER_MEMORY_LIMIT=-1

RUN apt-get update && apt-get install -y --no-install-recommends \
        ca-certificates \
        curl \
        gnupg \
        git \
        unzip \
        libpq-dev \
        libzip-dev \
        librabbitmq-dev \
        libssl-dev \
        pkg-config \
        libicu-dev \
        libonig-dev \
    && install -d /usr/share/postgresql-common/pgdg \
    && curl -fsSL -o /usr/share/postgresql-common/pgdg/apt.postgresql.org.asc https://www.postgresql.org/media/keys/ACCC4CF8.asc \
    && echo "deb [signed-by=/usr/share/postgresql-common/pgdg/apt.postgresql.org.asc] https://apt.postgresql.org/pub/repos/apt bookworm-pgdg main" \
        > /etc/apt/sources.list.d/pgdg.list \
    && apt-get update \
    && apt-get install -y --no-install-recommends postgresql-client-18 \
    && docker-php-ext-install -j"$(nproc)" opcache pdo_pgsql zip intl mbstring \
    && pecl install amqp redis \
    && docker-php-ext-enable amqp redis \
    && rm -rf /var/lib/apt/lists/*

COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

WORKDIR /workspace

COPY packages/persistence/ /workspace/packages/persistence/

COPY backend/composer.json backend/composer.lock /workspace/backend/
RUN cd /workspace/backend && composer install --prefer-dist --no-scripts --no-interaction

COPY admin/composer.json admin/composer.lock /workspace/admin/
RUN cd /workspace/admin && composer install --prefer-dist --no-scripts --no-interaction

COPY backend/ /workspace/backend/
COPY admin/ /workspace/admin/

RUN cd /workspace/backend && composer dump-autoload --classmap-authoritative --no-interaction
RUN cd /workspace/admin && composer dump-autoload --classmap-authoritative --no-interaction

COPY docker/php/docker-entrypoint.sh /usr/local/bin/docker-entrypoint.sh
RUN chmod +x /usr/local/bin/docker-entrypoint.sh

ENTRYPOINT ["/usr/local/bin/docker-entrypoint.sh"]
CMD ["php-fpm"]