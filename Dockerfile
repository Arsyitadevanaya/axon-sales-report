# syntax=docker/dockerfile:1

# =============================================================================
#  Axon Sales Dashboard
#
#  Image khusus DEVELOPMENT (dipakai docker-compose.yml).
#
#  Stage          Isi                          Dipakai oleh
#  -------------- ---------------------------- ---------------------------
#  vendor-dev     composer install (+ dev)     dev
#  php-base       php-fpm + ekstensi + config  diwarisi dev di bawah
#  dev            php-base + composer + vendor docker-compose.yml (default)
#
#  Build dev : docker compose build        (target terakhir = dev)
#
#  Catatan: docker-compose.yml memakai bind mount ke source, jadi isi image
#  ini terutama untuk menyediakan composer dan vendor (dengan dev dependency)
#  yang diisi ke named volume `vendor` saat container pertama kali start.
#
#  Mesin produksi (image runtime tanpa composer / dev-dep, aset frontend
#  prebuilt) sengaja dihapus saat ini dan akan dibuat ulang ketika tahap
#  produksi dimulai.
# =============================================================================

ARG PHP_VERSION=8.2

# -----------------------------------------------------------------------------
#  1. Dependency PHP development (pakai phpunit, pint, sail, dll.)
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
#  2. Base PHP: ekstensi, php.ini, php-fpm pool
# -----------------------------------------------------------------------------
FROM php:${PHP_VERSION}-fpm-alpine AS php-base

# intl  -> format angka/tanggal (kalender & filter dashboard)
# zip   -> composer, ekspor arsip
# pcntl -> queue worker & pail (tidak ada di Windows, makanya tidak dipakai di host)
# Runtime lib (icu-libs, libzip, oniguruma) dipasang eksplisit BUKAN di dalam
# .build-deps: `apk del .build-deps` di bawah hanya menghapus paket -dev,
# kalau tidak libicuio.so/libzip.so ikut terhapus dan php gagal me-load intl/zip.
RUN apk add --no-cache icu-libs libzip oniguruma \
    && apk add --no-cache --virtual .build-deps \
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

# File .sh di repo tidak menyimpan bit eksekusi (git mode 100644), jadi
# pastikan executable di image. Tanpa ini container gagal start dengan
# `exec: /usr/local/bin/entrypoint: permission denied`.
RUN chmod +x /usr/local/bin/entrypoint

WORKDIR /var/www/html

ENTRYPOINT ["/usr/local/bin/entrypoint"]
CMD ["php-fpm", "-F"]

# -----------------------------------------------------------------------------
#  3. Dev (default / stage terakhir)
#     Menambah composer supaya `composer install` bisa dijalankan di dalam
#     container, dan memakai vendor yang sudah ada dev dependency-nya.
# -----------------------------------------------------------------------------
FROM php-base AS dev

ENV COMPOSER_ALLOW_SUPERUSER=1

COPY . .

USER root
RUN apk add --no-cache git unzip

COPY --from=composer:2 /usr/bin/composer /usr/local/bin/composer
COPY --from=vendor-dev /app/vendor /var/www/html/vendor

# Storage & cache ikut ter-bind mount di compose, jadi izin yang ter-bake di
# image tidak berlaku. Default 777 supaya uid host (yang bisa berbeda dari
# www-data) tetap bisa menulis. vendor perlu 777 juga: named volume `vendor`
# diisi dari folder ini, dan user compose bisa uid apa saja. Entry point
# memakai composer bila `vendor/` masih kosong (volume baru).
RUN mkdir -p \
        storage/app/public \
        storage/framework/cache/data \
        storage/framework/sessions \
        storage/framework/views \
        storage/logs \
        bootstrap/cache \
    && chmod -R 777 storage bootstrap/cache vendor

USER www-data

EXPOSE 9000