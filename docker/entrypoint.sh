#!/bin/sh
# =============================================================================
#  Entry point container Axon Sales Dashboard
#
#  Urutan:
#    1. pastikan direktori runtime ada
#    2. tunggu MySQL siap
#    3. pastikan vendor/ ada (dev: volume mungkin masih kosong)
#    4. pastikan APP_KEY ada
#    5. migrate + seed bila AUTO_MIGRATE=true
#    6. cache konfigurasi di produksi
#    7. jalankan perintah container (php-fpm / artisan / composer ...)
#
#  Semua langkah opsional dikendalikan env, supaya file yang sama dipakai
#  oleh image dev maupun produksi:
#
#    AUTO_MIGRATE   true|false   default false
#    AUTO_SEED      true|false   default false
#    DB_WAIT_TIMEOUT  detik      default 120
#
#  Catatan: image produksi tidak memuat composer, jadi langkah 3 hanya jalan
#  bila composer tersedia (image dev).
# =============================================================================

set -e

cd /var/www/html

log() {
    printf '[entrypoint] %s\n' "$1"
}

# -----------------------------------------------------------------------------
#  1. Direktori runtime
#     Pada image produksi sudah ada & sudah di-chown. Pada dev, storage ikut
#     bind mount dari host, jadi harus dibuat ulang di sini.
# -----------------------------------------------------------------------------
mkdir -p \
    storage/app/public \
    storage/framework/cache/data \
    storage/framework/sessions \
    storage/framework/views \
    storage/logs \
    bootstrap/cache 2>/dev/null || true

# -----------------------------------------------------------------------------
#  2. Tunggu MySQL
#     Service mysql di docker compose baru siap setelah initdb mengimpor
#     dataset classicmodels (3.864 baris), yang butuh beberapa detik.
# -----------------------------------------------------------------------------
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

# -----------------------------------------------------------------------------
#  3. vendor/
#     Volume `vendor` di compose memakai named volume: isinya diisi otomatis
#     dari image saat pertama kali dipakai, tapi tetap perlu dicek.
# -----------------------------------------------------------------------------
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

# -----------------------------------------------------------------------------
#  4. APP_KEY
#     Di dev, .env ada di host (bind mount) sehingga key:generate menulis
#     kembali ke sana. Di produksi tidak ada .env, jadi APP_KEY wajib diisi
#     di env file — lebih baik gagal cepat daripada diam-diam memakai key baru.
# -----------------------------------------------------------------------------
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

# -----------------------------------------------------------------------------
#  5. Migration & seeder
#     Dev  : AUTO_MIGRATE + AUTO_SEED true, jadi `docker compose up` saja
#            sudah cukup (RoleSeeder idempotent, aman diulang).
#     Prod : dijalankan lewat service `migrate` sekali saat deploy.
# -----------------------------------------------------------------------------
if [ "${AUTO_MIGRATE:-false}" = "true" ]; then
    log "menjalankan migrate"
    php artisan migrate --force --no-interaction

    if [ "${AUTO_SEED:-false}" = "true" ]; then
        log "menjalankan db:seed"
        php artisan db:seed --force --no-interaction
    fi
fi

# -----------------------------------------------------------------------------
#  6. Cache konfigurasi (produksi saja)
#     route:cache SENGAJA tidak dipakai: routes/web.php masih memuat closure,
#     dan route:cache gagal pada closure.
#     Dilakukan saat start, bukan saat build, supaya password tidak ikut
#     ter-bake ke layer image (TM-21).
# -----------------------------------------------------------------------------
if [ "${APP_ENV:-production}" = "production" ] && [ "${AUTO_MIGRATE:-false}" != "true" ]; then
    log "cache konfigurasi + view"
    php artisan config:cache --no-interaction
    php artisan view:cache --no-interaction
fi

# -----------------------------------------------------------------------------
#  7. Serahkan ke perintah container
# -----------------------------------------------------------------------------
exec "$@"
