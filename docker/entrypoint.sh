#!/bin/sh

set -e

cd /var/www/html

log() {
    printf '[entrypoint] %s\n' "$1"
}

mkdir -p \
    storage/app/public \
    storage/framework/cache/data \
    storage/framework/sessions \
    storage/framework/views \
    storage/logs \
    bootstrap/cache 2>/dev/null || true

if [ -n "${DB_HOST:-}" ]; then
    DB_WAIT_TIMEOUT="${DB_WAIT_TIMEOUT:-120}"
    log "menunggu database ${DB_HOST}:${DB_PORT:-3306} (maks ${DB_WAIT_TIMEOUT}s)"

    php -r '
        $host    = getenv("DB_HOST");
        $port    = getenv("DB_PORT") ?: "3306";
        $db      = getenv("DB_DATABASE");
        $user    = getenv("DB_USERNAME");
        $pass    = (string) getenv("DB_PASSWORD");
        $timeout = (int) (getenv("DB_WAIT_TIMEOUT") ?: 120);
        $deadline = time() + $timeout;

        while (time() < $deadline) {
            try {
                new PDO("mysql:host={$host};port={$port};dbname={$db}", $user, $pass);
                exit(0);
            } catch (Throwable $e) {
                sleep(2);
            }
        }

        fwrite(STDERR, "Database {$host} tidak siap dalam {$timeout} detik\n");
        exit(1);
    ' || exit 1

    log "database siap"
fi

if [ ! -f vendor/autoload.php ]; then
    if command -v composer >/dev/null 2>&1; then
        log "vendor/ kosong, menjalankan composer install"
        composer install --no-interaction --prefer-dist --no-progress
    else
        log "FATAL: vendor/autoload.php tidak ada dan image ini tidak memuat composer."
        log "       Build ulang image: docker compose build --no-cache"
        exit 1
    fi
fi

if [ -z "${APP_KEY:-}" ]; then
    if [ -f .env ]; then
        log "APP_KEY kosong, membuat key baru"
        php artisan key:generate --force --no-interaction
    else
        log "FATAL: APP_KEY kosong dan tidak ada .env untuk menyimpan key baru."
        log "       Isi APP_KEY di file env yang dipakai container."
        exit 1
    fi
fi

if [ "${AUTO_MIGRATE:-false}" = "true" ]; then
    log "menjalankan migrate"
    php artisan migrate --force --no-interaction

    if [ "${AUTO_SEED:-false}" = "true" ]; then
        log "menjalankan db:seed"
        php artisan db:seed --force --no-interaction
    fi
fi

if [ "${APP_ENV:-production}" = "production" ] && [ "${AUTO_MIGRATE:-false}" != "true" ]; then
    log "cache konfigurasi + view"
    php artisan config:cache --no-interaction
    php artisan view:cache --no-interaction
fi

exec "$@"
