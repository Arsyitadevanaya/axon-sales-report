# syntax=docker/dockerfile:1

# =============================================================================
#  Axon Sales Dashboard
#
#  Stage          Isi                          Dipakai oleh
#  -------------- ---------------------------- ---------------------------
#  assets         npm ci + vite build          runtime, dev
#  vendor         composer install --no-dev    runtime (produksi)
#  vendor-dev     composer install (+ dev)     dev
#  php-base       php-fpm + ekstensi + config  diwarisi semua stage di bawah
#  runtime        image produksi, non-root     docker-compose.prod.yml
#  dev            runtime + composer           docker-compose.yml (default)
#
#  Build produksi : docker build --target runtime -t axon-sales-report:prod .
#  Build dev      : docker compose build           (target terakhir = dev)
#
#  Catatan: docker-compose.yml memakai bind mount ke source, jadi tahap build
#  di atas terutama dipakai image produksi. Image dev tetap bisa dibangun bila
#  perlu (mis. menjalankan container tanpa bind mount).
# =============================================================================

ARG PHP_VERSION=8.2
ARG NODE_VERSION=22

# -----------------------------------------------------------------------------
#  1. Aset frontend (Vite) -> public/build
# -----------------------------------------------------------------------------
FROM node:${NODE_VERSION}-alpine AS assets

WORKDIR /app

COPY package.json package-lock.json ./
RUN npm ci

# Hanya berkas yang di-build Vite yang disalin, supaya cache layer tetap
# valid saat hanya kode aplikasi yang berubah.
COPY vite.config.js ./
COPY resources/ ./resources/

# resources/css/app.css punya @source yang menunjuk ke
# vendor/laravel/framework/.../Pagination/resources/views/*.blade.php dan
# storage/framework/views/*.php. Tanpa keduanya, kelas Tailwind untuk
# pagination tidak ikut ter-build dan styling-nya hilang di produksi.
COPY --from=vendor /app/vendor ./vendor
RUN mkdir -p public/build storage/framework/views && npm run build

# -----------------------------------------------------------------------------
#  2. Dependency PHP produksi (tanpa dev dependency)
# -----------------------------------------------------------------------------
FROM composer:2 AS vendor

WORKDIR /app
ENV COMPOSER_ALLOW_SUPERUSER=1 \
    COMPOSER_NO_INTERACTION=1

COPY composer.json composer.lock ./
RUN composer install \
        --no-dev \
        --no-scripts \
        --no-autoloader \
        --prefer-dist \
        --no-progress

# composer install di atas sengaja --no-scripts: artisan belum ada di image.
# composer dump-autoload di bawah menjalankan hook post-autoload-dump, yaitu
# `artisan package:discover` — itu yang menulis bootstrap/cache/packages.php.
# post-update-cmd (vendor:publish --tag=laravel-assets) tidak dijalankan:
# tag itu tidak terdaftar di paket yang terpasang, dan hasil publish-nya
# tetap hilang karena public/ diambil dari build context.
COPY . .
RUN composer dump-autoload --no-dev --classmap-authoritative

# -----------------------------------------------------------------------------
#  3. Dependency PHP development (pakai phpunit, pint, sail, dll.)
# -----------------------------------------------------------------------------
FROM composer:2 AS vendor-dev

WORKDIR /app
ENV COMPOSER_ALLOW_SUPERUSER=1 \
    COMPOSER_NO_INTERACTION=1

COPY composer.json composer.lock ./
RUN composer install \
        --no-scripts \
        --no-autoloader \
        --prefer-dist \
        --no-progress

COPY . .
# Tanpa --classmap-authoritative: di dev class baru harus langsung ketahuan
# tanpa rebuild image. Hook post-autoload-dump (package:discover) ikut jalan.
RUN composer dump-autoload

# -----------------------------------------------------------------------------
#  4. Base PHP: ekstensi, php.ini, php-fpm pool
# -----------------------------------------------------------------------------
FROM php:${PHP_VERSION}-fpm-alpine AS php-base

# intl  -> format angka/tanggal (kalender & filter dashboard)
# zip   -> composer, ekspor arsip
# pcntl -> queue worker & pail (tidak ada di Windows, makanya tidak dipakai di host)
RUN apk add --no-cache --virtual .build-deps \
        icu-dev \
        libzip-dev \
        oniguruma-dev \
        $PHPIZE_DEPS \
    && docker-php-ext-install -j"$(nproc)" \
        bcmath \
        intl \
        mbstring \
        opcache \
        pcntl \
        pdo_mysql \
        zip \
    && apk del .build-deps

COPY docker/php/php.ini /usr/local/etc/php/conf.d/zz-app.ini
COPY docker/php/zz-fpm.conf /usr/local/etc/php-fpm.d/zz-app.conf
COPY docker/entrypoint.sh /usr/local/bin/entrypoint

WORKDIR /var/www/html

ENTRYPOINT ["/usr/local/bin/entrypoint"]
CMD ["php-fpm", "-F"]

# -----------------------------------------------------------------------------
#  5. Runtime / produksi
#     Single stage: aplikasi, vendor, dan aset frontend sudah jadi bake di image.
#     Tidak ada bind mount, tidak ada composer, tidak ada Node.
# -----------------------------------------------------------------------------
FROM php-base AS runtime

ENV APP_ENV=production \
    APP_DEBUG=false

# --no-dev: composer + phpunit + pint tidak ikut ke image produksi.
# validate_timestamps=0 aman karena image dibangun ulang tiap deploy.
RUN printf '%s\n' \
        'opcache.validate_timestamps=0' \
        'opcache.enable=1' \
        'opcache.memory_consumption=192' \
        'opcache.max_accelerated_files=20000' \
        'opcache.jit_buffer_size=0' \
        > /usr/local/etc/php/conf.d/zz-opcache-prod.ini

COPY --from=vendor  /app/vendor      ./vendor
COPY --from=assets /app/public/build ./public/build
COPY . .

# non-root (SEC-29): aplikasi berjalan sebagai www-data (uid 82), bukan root.
RUN mkdir -p \
        storage/app/public \
        storage/framework/cache/data \
        storage/framework/sessions \
        storage/framework/views \
        storage/logs \
        bootstrap/cache \
    && chown -R www-data:www-data /var/www/html \
    && chmod -R 775 storage bootstrap/cache

USER www-data

EXPOSE 9000

# -----------------------------------------------------------------------------
#  6. Dev (default / stage terakhir)
#     Menambah composer supaya `composer install` bisa dijalankan di dalam
#     container, dan memakai vendor yang sudah ada dev dependency-nya.
# -----------------------------------------------------------------------------
FROM runtime AS dev

ENV COMPOSER_ALLOW_SUPERUSER=1

USER root
RUN apk add --no-cache git unzip

COPY --from=composer:2 /usr/bin/composer /usr/local/bin/composer
COPY --from=vendor-dev /app/vendor /var/www/html/vendor

# Storage & cache ikut ter-bind mount di compose, jadi izin yang ter-bake di
# image tidak berlaku. Default 777 supaya uid host (yang bisa berbeda dari
# www-data) tetap bisa menulis. vendor perlu 777 juga: named volume `vendor`
# diisi dari folder ini, dan user compose bisa uid apa saja.
RUN chmod -R 777 storage bootstrap/cache vendor

USER www-data
