# InventoryOS API — PHP-FPM image
# Multi-stage: install PHP deps in a builder stage (keeps composer/dev tools
# out of the final image), then copy only the app + vendor into a slim runtime.
#
# composer.lock is REQUIRED, not optional — this COPY line intentionally does
# NOT use a wildcard (composer.lock*). If composer.lock doesn't exist yet,
# generate a real one first with:
#   docker run --rm -v "$PWD":/app -w /app composer:2 update --no-interaction
# then re-run `docker compose build`. A build that silently proceeded without
# a lock file would resolve whatever package versions happen to be newest at
# build time — different every build, impossible to reproduce, and a real
# source of "works on my machine" bugs.

FROM composer:2 AS vendor

WORKDIR /app
COPY composer.json composer.lock ./
RUN composer install \
    --no-dev \
    --no-scripts \
    --no-interaction \
    --prefer-dist \
    --no-progress \
    --optimize-autoloader

FROM php:8.4-fpm-alpine AS app

RUN apk add --no-cache \
    libzip-dev \
    libpng-dev \
    freetype-dev \
    jpeg-dev \
    icu-dev \
    oniguruma-dev \
    $PHPIZE_DEPS \
    && docker-php-ext-configure gd --with-freetype --with-jpeg \
    && docker-php-ext-install \
        pdo_mysql \
        mbstring \
        exif \
        pcntl \
        bcmath \
        gd \
        zip \
        intl \
        opcache \
    && pecl install redis \
    && docker-php-ext-enable redis \
    && apk del $PHPIZE_DEPS

# Production-tuned PHP/OPcache settings.
COPY docker/php/opcache.ini /usr/local/etc/php/conf.d/opcache-custom.ini
COPY docker/php/php.ini /usr/local/etc/php/conf.d/zz-custom.ini

WORKDIR /var/www/html

COPY --from=vendor /app/vendor ./vendor
COPY . .

RUN addgroup -g 1000 www && adduser -G www -g www -s /bin/sh -D www \
    && chown -R www:www /var/www/html \
    && chmod -R 775 storage bootstrap/cache

USER www

EXPOSE 9000
CMD ["php-fpm"]
