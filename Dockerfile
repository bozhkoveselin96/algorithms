# syntax=docker/dockerfile:1
# One-container build for free hosts such as Render: the PHP 8.6 API and the
# built React visualizer are served together by PHP's built-in server on $PORT.
# Local development still uses docker-compose.yml.

FROM node:lts-alpine AS web
WORKDIR /app
COPY frontend/package.json frontend/package-lock.json ./
RUN npm ci --no-audit --no-fund
COPY frontend/ .
RUN npm run build

FROM php:8.6-cli AS vendor
RUN apt-get update && apt-get install -y --no-install-recommends unzip && rm -rf /var/lib/apt/lists/*
COPY --from=composer:2 /usr/bin/composer /usr/bin/composer
WORKDIR /app
COPY composer.json composer.lock ./
COPY src ./src
RUN composer install --no-dev --no-interaction --no-progress --classmap-authoritative

FROM php:8.6-cli
RUN apt-get update && apt-get install -y --no-install-recommends libonig-dev \
    && docker-php-ext-install mbstring && rm -rf /var/lib/apt/lists/*
WORKDIR /app
COPY --from=vendor /app/vendor ./vendor
COPY public ./public
COPY src ./src
COPY deploy/router.php ./router.php
COPY --from=web /app/dist /srv/web
USER www-data
ENV PHP_CLI_SERVER_WORKERS=4 PORT=10000
EXPOSE 10000
CMD ["sh", "-c", "exec php -S 0.0.0.0:${PORT} -t /srv/web /app/router.php"]
