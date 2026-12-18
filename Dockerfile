# PHP-Version: immer der neueste stabile Branch (Stand November 2026: 8.5)
# Steht an drei Stellen, im selben Commit ändern: Dockerfile, composer.json, .devcontainer/devcontainer.json
ARG PHP_VERSION=8.5

# --- Stufe 1: Frontend-Assets (Vite) ---
FROM node:25-alpine AS assets
WORKDIR /app
COPY package*.json ./
RUN npm ci
COPY . .
RUN npm run build

# --- Stufe 2: Composer (gleiche PHP-Version wie Runtime) ---
FROM serversideup/php:${PHP_VERSION}-cli-alpine AS vendor
WORKDIR /app
COPY composer.json composer.lock ./
# intl is installed in the runtime stage below; this stage only resolves and copies packages
RUN composer install --no-dev --no-scripts --no-autoloader --prefer-dist --no-interaction --ignore-platform-req=ext-intl
COPY . .
# --no-scripts: kein artisan beim Build (Dateien gehören root, der Build läuft als www-data);
# das Package-Manifest erzeugt Laravel beim Start bzw. AUTORUN optimize
RUN composer dump-autoload --optimize --no-dev --no-scripts

# --- Stufe 3: Runtime ---
FROM serversideup/php:${PHP_VERSION}-fpm-nginx-alpine

# Kurzer Commit-Hash für die Versionsanzeige (wird von der GitHub Action gesetzt)
ARG GIT_SHA=unknown

ENV AUTORUN_ENABLED=true \
    AUTORUN_LARAVEL_MIGRATION=true \
    PHP_OPCACHE_ENABLE=1 \
    PHP_UPLOAD_MAX_FILE_SIZE=25M \
    PHP_POST_MAX_SIZE=30M \
    PHP_MEMORY_LIMIT=256M \
    NGINX_CLIENT_MAX_BODY_SIZE=30M

USER root
RUN install-php-extensions intl gd zip bcmath exif pdo_pgsql \
    && apk upgrade --no-cache
# Legt fehlende storage-Ordner im Volume an, bevor AUTORUN läuft
COPY --chmod=755 docker/entrypoint.d/40-storage.sh /etc/entrypoint.d/40-storage.sh
USER www-data

WORKDIR /var/www/html
COPY --chown=www-data:www-data --from=vendor /app /var/www/html
COPY --chown=www-data:www-data --from=assets /app/public/build /var/www/html/public/build
RUN echo "${GIT_SHA}" > /var/www/html/VERSION_HASH
