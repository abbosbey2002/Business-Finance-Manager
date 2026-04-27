# syntax=docker/dockerfile:1.7

# ---------------------------------------------------------------------------
# Stage 1 — composer dependencies
# ---------------------------------------------------------------------------
FROM composer:2 AS composer-deps
WORKDIR /app
COPY composer.json composer.lock ./
RUN composer install \
        --no-dev \
        --no-interaction \
        --no-progress \
        --no-scripts \
        --prefer-dist \
        --optimize-autoloader

# ---------------------------------------------------------------------------
# Stage 2 — node / vite assets
# ---------------------------------------------------------------------------
FROM node:22-alpine AS node-assets
WORKDIR /app
COPY package.json package-lock.json* ./
RUN npm install --no-audit --no-fund
COPY resources ./resources
COPY vite.config.js postcss.config.* tailwind.config.* ./
RUN if [ -f vite.config.js ]; then npm run build || true; fi

# ---------------------------------------------------------------------------
# Stage 3 — runtime (php-fpm slim, non-root)
# ---------------------------------------------------------------------------
FROM php:8.4-fpm-alpine AS runtime

ARG UID=1000
ARG GID=1000

ENV COMPOSER_ALLOW_SUPERUSER=1 \
    PHP_OPCACHE_ENABLE=1 \
    PHP_OPCACHE_VALIDATE_TIMESTAMPS=0

RUN apk add --no-cache \
        bash \
        git \
        curl \
        icu-dev \
        libpq-dev \
        libzip-dev \
        oniguruma-dev \
        autoconf \
        g++ \
        make \
        linux-headers \
        $PHPIZE_DEPS \
    && docker-php-ext-install \
        bcmath \
        intl \
        opcache \
        pcntl \
        pdo_pgsql \
        zip \
    && pecl install redis \
    && docker-php-ext-enable redis \
    && apk del autoconf g++ make linux-headers $PHPIZE_DEPS \
    && rm -rf /tmp/* /var/cache/apk/*

# Non-root user matching host UID/GID
RUN addgroup -g ${GID} app \
    && adduser -D -u ${UID} -G app -s /bin/bash app \
    && mkdir -p /var/www \
    && chown -R app:app /var/www

COPY docker/php/php.ini /usr/local/etc/php/conf.d/zz-app.ini
COPY docker/php/www.conf /usr/local/etc/php-fpm.d/www.conf

WORKDIR /var/www
COPY --chown=app:app . /var/www
COPY --from=composer-deps --chown=app:app /app/vendor /var/www/vendor
COPY --from=node-assets --chown=app:app /app/public/build /var/www/public/build

# Composer binary for runtime maintenance (cache:clear, schedule:run, etc.)
COPY --from=composer:2 /usr/bin/composer /usr/local/bin/composer

USER app

EXPOSE 9000
CMD ["php-fpm", "-F"]
