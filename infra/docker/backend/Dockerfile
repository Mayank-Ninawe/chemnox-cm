# syntax=docker/dockerfile:1
# Chemnox backend. Build from the repository root:
#   docker build -f infra/docker/backend/Dockerfile --target app -t chemnox/backend .
#   docker build -f infra/docker/backend/Dockerfile --target web -t chemnox/web .

FROM composer:2.11.4 AS composer
FROM mlocati/php-extension-installer:2.13.4 AS extension-installer

# ---- PHP runtime shared by every PHP stage ----------------------------------
FROM php:8.3.38-fpm-bookworm AS php-base
COPY --from=extension-installer /usr/bin/install-php-extensions /usr/local/bin/
RUN install-php-extensions bcmath calendar exif gd intl opcache pcntl pdo_mysql redis zip
COPY infra/docker/backend/php.ini /usr/local/etc/php/conf.d/zz-chemnox.ini
COPY infra/docker/backend/php-fpm.conf /usr/local/etc/php-fpm.d/www.conf
COPY --chmod=755 infra/docker/backend/entrypoint.sh /usr/local/bin/entrypoint
COPY --chmod=755 infra/docker/backend/setup.sh /usr/local/bin/chemnox-setup
WORKDIR /var/www/html
ENTRYPOINT ["entrypoint"]
CMD ["php-fpm"]

# ---- PHP dependencies -------------------------------------------------------
FROM php-base AS vendor
COPY --from=composer /usr/bin/composer /usr/local/bin/composer
RUN apt-get update && apt-get install -y --no-install-recommends unzip && rm -rf /var/lib/apt/lists/*
ENV COMPOSER_ALLOW_SUPERUSER=1
COPY apps/backend/ ./
RUN composer install --no-dev --no-interaction --no-progress --prefer-dist --optimize-autoloader --no-scripts \
    && composer clear-cache

# ---- Admin and Shop CSS/JS (Vite) -------------------------------------------
FROM node:22.24.0-bookworm-slim AS assets
ENV PLAYWRIGHT_SKIP_BROWSER_DOWNLOAD=1
WORKDIR /src
# Tailwind scans the Blade files of the packages, so they are all needed here.
COPY apps/backend/packages ./packages
COPY apps/backend/public ./public
RUN set -e; for package in Admin Shop; do \
        cd /src/packages/Webkul/$package; \
        npm ci --no-audit --no-fund; \
        npm run build; \
        rm -rf node_modules; \
    done; npm cache clean --force

# ---- Development: source is bind-mounted by docker-compose.dev.yml -----------
FROM php-base AS dev
ARG APP_UID=1000
ARG APP_GID=1000
COPY --from=composer /usr/bin/composer /usr/local/bin/composer
RUN apt-get update && apt-get install -y --no-install-recommends git unzip && rm -rf /var/lib/apt/lists/* \
    && groupmod -o -g "$APP_GID" www-data && usermod -o -u "$APP_UID" www-data \
    && chown -R www-data:www-data /var/www \
    && printf 'opcache.validate_timestamps=1\ndisplay_errors=On\n' > /usr/local/etc/php/conf.d/zzz-dev.ini
ENV COMPOSER_HOME=/tmp/composer XDG_CONFIG_HOME=/tmp
USER www-data

# ---- Production PHP: used by app, worker, scheduler and setup ----------------
FROM php-base AS app
COPY --from=vendor /var/www/html ./
COPY --from=assets /src/public/themes ./public/themes
# The app checks that a .env file exists; real values come from the environment.
RUN touch .env \
    && ln -sfn /var/www/html/storage/app/public public/storage \
    && chown -R www-data:www-data storage bootstrap/cache
# Lets "php artisan tinker" work without a writable home folder.
ENV XDG_CONFIG_HOME=/tmp
USER www-data
EXPOSE 9000

# ---- Nginx ------------------------------------------------------------------
FROM nginxinc/nginx-unprivileged:1.31.7-alpine AS web
COPY infra/docker/nginx/default.conf /etc/nginx/conf.d/default.conf
COPY --from=app /var/www/html/public /var/www/html/public
EXPOSE 8080
