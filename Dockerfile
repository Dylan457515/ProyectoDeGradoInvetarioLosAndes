FROM php:8.2-apache AS php-base
RUN apt-get update \
    && apt-get install -y --no-install-recommends libpng-dev libjpeg62-turbo-dev libwebp-dev libzip-dev \
    && docker-php-ext-configure gd --with-jpeg --with-webp \
    && docker-php-ext-install -j2 pdo_mysql bcmath gd zip \
    && rm -rf /var/lib/apt/lists/*

FROM php-base AS dependencies
RUN apt-get update && apt-get install -y --no-install-recommends unzip && rm -rf /var/lib/apt/lists/*
COPY --from=composer:2 /usr/bin/composer /usr/local/bin/composer
ENV COMPOSER_ALLOW_SUPERUSER=1
WORKDIR /var/www/html
COPY composer.json composer.lock ./
COPY docker/descargas-composer.php /tmp/descargas-composer.php
RUN --mount=type=cache,target=/var/cache/composer \
    php /tmp/descargas-composer.php \
    && COMPOSER_CACHE_DIR=/var/cache/composer composer install --no-interaction --prefer-dist --no-scripts

FROM node:22-bookworm-slim AS assets
WORKDIR /build
COPY package.json package-lock.json ./
RUN npm ci
COPY . .
COPY --from=dependencies /var/www/html/vendor ./vendor
RUN npm run build

FROM php-base
WORKDIR /var/www/html
COPY --from=dependencies /var/www/html/vendor ./vendor
COPY --from=dependencies /usr/local/bin/composer /usr/local/bin/composer
ENV COMPOSER_ALLOW_SUPERUSER=1
COPY . .
COPY --from=assets /build/public/build ./public/build
COPY docker/apache.conf /etc/apache2/sites-available/000-default.conf
RUN docker-php-ext-install -j2 pcntl \
    && a2enmod rewrite proxy proxy_http proxy_wstunnel \
    && chmod -R a+rX app bootstrap config database public resources routes \
    && mkdir -p bootstrap/cache storage/logs storage/framework/cache/data storage/framework/sessions storage/framework/views storage/app/public \
    && touch .env \
    && composer dump-autoload --optimize --no-interaction \
    && php artisan storage:link \
    && chown -R www-data:www-data storage bootstrap/cache
