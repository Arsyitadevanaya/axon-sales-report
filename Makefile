# =============================================================================
#  Axon Sales Dashboard
#
#  YANG MANUSIA LAKUKAN (2 langkah, sekali saja):
#
#    1. Buat database   : CREATE DATABASE classicmodels
#    2. Isi .env        : copy .env.example .env, lalu ubah DB_* ke MySQL
#
#  SELANJUTNYA otomatisdari Makefile:
#
#    make setup         install + import dataset + migrate + seed + cek data
#    make dev           jalankan server + queue + vite
#
#  Isi .env TIDAK pernah diubah oleh Makefile ini, dan database TIDAK pernah
#  dibuat atau dihapus oleh Makefile ini.
# =============================================================================

# Shell yang dipakai make untuk setiap recipe & untuk $(shell ...).
# Wajib DITARUH sebelum baris `UNAME_S := $(shell ...)` di bawah.
#  - Windows  : pakai sh.exe (ada di Git for Windows); tanpa ini make Windows
#               justru memakai cmd.exe untuk menjalankan recipe.
#  - Linux    : biarkan /bin/sh. JANGAN menaruh sh.exe sebelum $(shell uname),
#               karena di Linux make akan mencetak
#               `make: sh.exe: No such file or directory` saat parsing.
ifdef COMSPEC
	SHELL := sh.exe
else
	SHELL := /bin/sh
endif

.DEFAULT_GOAL := help

# -----------------------------------------------------------------------------
#  Deteksi platform
#    Windows tidak punya ekstensi pcntl, jadi 'composer run dev' (yang memuat
#    pail) akan gagal. Di situ kita pakai composer run dev:win.
# -----------------------------------------------------------------------------
UNAME_S := $(shell uname -s 2>/dev/null || echo Unknown)

ifneq (,$(findstring MINGW,$(UNAME_S)))
	PLATFORM := windows
else ifneq (,$(findstring MSYS,$(UNAME_S)))
	PLATFORM := windows
else ifneq (,$(findstring CYGWIN,$(UNAME_S)))
	PLATFORM := windows
else
	PLATFORM := linux
endif

ifeq ($(PLATFORM),windows)
	SHELL := sh.exe
	DEV   := composer run dev:win
else
	SHELL := /bin/sh
	DEV   := composer run dev
endif

DB     := classicmodels
DBUSER ?= root
DUMP   := source/axon_sales_mysql.sql
ROWS   := 3864

# Stack development (docker-compose.yml). Env dibaca dari .env biasa — compose
# membaca .env di folder proyek untuk interpolasi dan env_file service.
# Dipakai laptop (show hasil) dan VPS development.
DEV_COMPOSE := docker compose -f docker-compose.yml

.PHONY: help check install import verify setup migrate seed fix quality dev test clean
.PHONY: deploy-dev health-dev reload-php logs-dev ps-dev down-dev

# -----------------------------------------------------------------------------
help:
	@echo ""
	@echo "  Axon Sales Dashboard  ($(PLATFORM))"
	@echo "  =========================================="
	@echo ""
	@echo "  Developer baru, dua langkah manual dulu:"
	@echo ""
	@echo "    1. Buat database  :  CREATE DATABASE classicmodels"
	@echo "    2. Isi .env       :  copy .env.example .env"
	@echo "                        lalu ubah DB_CONNECTION=mysql dan DB_DATABASE=classicmodels"
	@echo ""
	@echo "  Setelah itu:"
	@echo ""
	@echo "    make setup       install + import dataset + migrate + seed + cek data"
	@echo "    make dev         jalankan server + queue + vite"
	@echo ""
	@echo "  Target lainnya:"
	@echo "    make check       pastikan .env sudah benar (MySQL)"
	@echo "    make install     composer install + npm install"
	@echo "    make import      import dataset saja (aman diulang)"
	@echo "    make verify      cek jumlah baris dataset"
	@echo "    make migrate     php artisan migrate"
	@echo "    make seed        php artisan db:seed"
	@echo "    make fix         data:quality --fix (TRIM + konversi utf8mb4)"
	@echo "    make quality     php artisan data:quality"
	@echo "    make test        php artisan test"
	@echo ""
	@echo "  Docker development (VPS / tunjukan hasil, push ke development):"
	@echo ""
	@echo "    make deploy-dev  build aset + start stack + health check"
	@echo "    make health-dev  cek /up DAN public/build/manifest.json"
	@echo "    make logs-dev    log container stack dev"
	@echo "    make ps-dev      status container stack dev"
	@echo "    make down-dev    stop stack dev (database tetap aman)"
	@echo "    make clean       bersihkan cache + build"
	@echo ""
	@echo "  Login development:"
	@echo "    admin@axon.test / analyst@axon.test / viewer@axon.test"
	@echo ""

# -----------------------------------------------------------------------------
#  Jaga: .env wajib ada dan wajib MySQL.
#  Ini dicek karena .env.example bawaan memakai sqlite. Kalau terlupa diubah,
#  migration jalan di SQLite sementara dataset ada di MySQL, dan semua chart
#  akan kosong tanpa error yang jelas.
# -----------------------------------------------------------------------------
check:
	@if [ ! -f .env ]; then \
		echo "[FAIL] .env belum ada."; \
		echo "       Jalankan: copy .env.example .env   (lalu isi DB_*)"; \
		exit 1; \
	fi
	@conn=$$(grep -E '^DB_CONNECTION=' .env | head -n 1 | cut -d= -f2 | tr -d '[:space:]"'); \
	if [ "$$conn" != "mysql" ]; then \
		echo "[FAIL] .env berisi DB_CONNECTION=$$conn"; \
		echo "       Dataset classicmodels ada di MySQL. Ubah ke DB_CONNECTION=mysql"; \
		exit 1; \
	fi
	@echo "[OK] .env memakai MySQL"

# -----------------------------------------------------------------------------
install: check
	composer install
	npm install
	@grep -qE '^APP_KEY=.+' .env || php artisan key:generate

# -----------------------------------------------------------------------------
#  Import dataset.
#
#  PENTING: dump hanya aman diimport ke database yang belum punya 8 tabel
#  dataset. Di dalam dump, tabel 'employees' dibuat lebih dulu (L305) dan
#  menunjuk FK ke 'offices' yang baru dibuat di L375. Kalau 'offices' sudah
#  ada dari import sebelumnya dan charset-nya sudah utf8mb4, FK latin1 ke
#  utf8mb4 itu ditolak MySQL dengan:
#      ERROR 3780 ... in foreign key constraint 'employees_ibfk_2'
#      are incompatible
#
#  Karena itu 8 tabel dataset dihapus lebih dulu, dengan urutan anak dulu.
#  Tabel aplikasi (users, cache, dll) tidak disentuh.
#
#  Setelah import, charset masih latin1. Diubah ke utf8mb4 oleh migration
#  000002, atau oleh 'make fix' bila import diulang.
# -----------------------------------------------------------------------------
import:
	@test -f '$(DUMP)' || { echo "[FAIL] $(DUMP) tidak ditemukan"; exit 1; }
	@echo "[==> ] Mengosongkan 8 tabel dataset"
	@mysql -u $(DBUSER) '$(DB)' -e "SET FOREIGN_KEY_CHECKS=0; DROP TABLE IF EXISTS orderdetails; DROP TABLE IF EXISTS payments; DROP TABLE IF EXISTS employees; DROP TABLE IF EXISTS customers; DROP TABLE IF EXISTS offices; DROP TABLE IF EXISTS orders; DROP TABLE IF EXISTS productlines; DROP TABLE IF EXISTS products;"
	@echo "[==> ] Import dataset ke database $(DB)"
	@mysql -u $(DBUSER) --default-character-set=utf8mb4 < '$(DUMP)'
	@$(MAKE) --no-print-directory verify

verify:
	@n=$$(mysql -u $(DBUSER) -N -B '$(DB)' -e "SELECT (SELECT COUNT(*) FROM customers)+(SELECT COUNT(*) FROM employees)+(SELECT COUNT(*) FROM offices)+(SELECT COUNT(*) FROM orderdetails)+(SELECT COUNT(*) FROM orders)+(SELECT COUNT(*) FROM payments)+(SELECT COUNT(*) FROM productlines)+(SELECT COUNT(*) FROM products);" 2>/dev/null | tr -d '[:space:]'); \
	if [ "$$n" = "$(ROWS)" ]; then \
		echo "[OK] Dataset berisi $$n baris"; \
	else \
		echo "[FAIL] Dataset berisi '$$n' baris, seharusnya $(ROWS)"; \
		echo "       Ulangi dengan: make import"; \
		exit 1; \
	fi

# -----------------------------------------------------------------------------
#  Urutan penting: import dulu, baru migrate.
#  Dump masuk sebagai latin1, lalu migration 000002 yang mengubah ke utf8mb4.
#  Kalau 'import' diulang, tabel kembali jadi latin1 tapi 'migrate' tidak
#  mengulang migration yang sudah tercatat. Karena itu 'setup' selalu
#  menutup dengan 'fix', yang menjalankan TRIM + konversi charset ulang.
# -----------------------------------------------------------------------------
migrate:
	php artisan migrate --force

seed:
	php artisan db:seed --force

fix:
	php artisan data:quality --fix

quality:
	php artisan data:quality

setup: install import migrate seed fix quality
	@echo ""
	@echo "[OK] Setup selesai. Jalankan 'make dev'."

# -----------------------------------------------------------------------------
dev:
	@echo ""
	@echo "  Server  : http://localhost:8000"
	@echo "  Login   : admin@axon.test / password"
	@echo "  Berhenti: Ctrl+C"
	@echo ""
	@$(DEV)

test:
	php artisan test

clean:
	php artisan optimize:clear
	rm -rf public/build node_modules/.vite
	@echo "[OK] Cache dan build artifact dibersihkan."

# =============================================================================
#  Docker development (varian docker-compose.yml)
#
#  TIDAK butuh .env.production — cukup .env biasa (copy .env.example .env).
#  Dipanggil .github/workflows/deploy.yml untuk branch development. Untuk
#  menunjukan hasil di laptop: make deploy-dev lalu buka http://localhost:8000
#  (login admin@axon.test / password).
#
#  `deploy-dev` menjalankan container `node` yang build aset frontend sekali
#  lalu selesai. Nginx (`web`) menunggu build itu sukses, jadi kalau build
#  gagal halaman tidak pernah muncul dengan aset setengah jadi.
# =============================================================================

deploy-dev:
	@test -f '.env' || { \
		echo "[FAIL] .env tidak ditemukan."; \
		echo "       Buat dari template: cp .env.example .env"; \
		exit 1; \
	}
	@echo "[==> ] Build + start stack development"
	@$(DEV_COMPOSE) up -d --build --force-recreate --remove-orphans \
		php queue node web
	@$(MAKE) --no-print-directory reload-php
	@$(MAKE) --no-print-directory health-dev
	@echo ""
	@echo "[OK] Stack development jalan: http://localhost:8000"

# Daftar service sengaja ditulis, bukan `up` tanpa argumen.
#
# `--force-recreate` memaksa `web` dan `php` dibuat ulang BERSAMA, jadi nginx
# selalu me-resolve IP `php` yang benar saat start. Tanpa itu, kalau `php`
# kebetulan dapat IP baru sementara `web` masih jalan, nginx mengunci IP lama
# dan membalas 502: "connect() failed (113: Host is unreachable)".
#
# `mysql` SENGAJA TIDAK ada di daftar. Ia di-recreate kalau `up` tanpa
# argumen, yang artinya database restart tiap deploy dan `php` menunggu
# healthcheck-nya. Volume `mysql-data` memang aman (data tidak hilang),
# tapi downtime-nya tidak perlu dibayar di sini untuk sebuah dev server.
#
# `--force-recreate` plus daftar service berarti `php` menjalankan ulang
# entrypoint-nya (migrate + seed). Keduanya idempotent, jadi aman.

# Minta php-fpm reload graceful (SIGUSR2) supaya worker baru mengambil
# manifest Vite terbaru.
#
# Kenapa ini wajib setelah mode build: Illuminate\Foundation\Vite menyimpan
# manifest di static array per proses dan TIDAK pernah memvalidasinya lagi
# (Vite.php, manifest()). Karena `vite build` memberi nama aset baru yang
# berhash dan menghapus yang lama, worker yang sudah pernah merender halaman
# akan terus menunjuk nama file yang sudah tidak ada -> semua aset 404 ->
# halaman putih. Dulu tidak terjadi karena `public/hot` membuat Laravel
# membaca hot file, bukan manifest.
#
# SIGUSR2 = reload graceful: permintaan yang sedang berjalan diselesaikan,
# worker baru mulai dari cache kosong. Dipakai, bukan `restart php`, karena
# restart akan menjalankan ulang entrypoint (migrate + seed) tanpa perlu.
#
# Sinyal dikirim dari HOST lewat `docker kill --signal`, bukan lewat
# `docker compose exec`. Alasannya: `exec` menyalakan shell di dalam
# container sebagai anak dari PID 1 (php-fpm). Saat SIGUSR2 memicu reload,
# php-fpm mengakhiri seluruh child-nya, termasuk shell pengirimnya. Exec itu
# lalu keluar non-zero, sempat memicu fallback `restart php`, dan php ikut
# mati saat health-dev sedang memeriksa. Hasilnya deploy gagal.
# `docker kill` tidak menyalakan proses apa pun di dalam container.
reload-php:
	@echo "[==> ] Reload php-fpm (buang cache manifest Vite)"
	@cid=$$($(DEV_COMPOSE) ps -q php); \
	if [ -z "$$cid" ]; then \
		echo "       container php belum jalan, reload dilewati"; \
	elif docker kill --signal USR2 "$$cid" >/dev/null 2>&1; then \
		echo "       SIGUSR2 terkirim ke php-fpm"; \
	else \
		echo "       SIGUSR2 gagal, fallback ke restart php"; \
		$(DEV_COMPOSE) restart php; \
	fi

# Cek dua hal, bukan satu:
#   - /up        -> PHP-FPM + nginx sudah melayani
#   - manifest   -> aset frontend benar-benar sudah di-build
# Hanya /up saja tidak cukup: PHP bisa sehat sementara public/build belum ada,
# sehingga setiap halaman meminta /build/... dan mendapat 404.
#
# `wget http://127.0.0.1/up` di dalam container `web` SENGAJA dipakai sebagai
# satu-satunya gerbang, karena itu satu-satunya cek yang benar-benar melewati
# jalur yang dipakai user: browser -> nginx -> fastcgi -> php.
#
# Tidak ditambah cek `nc -z php 9000` atau `getent hosts php` sebagai gerbang.
# Second itu menguji DNS dan TCP ke `php:9000` dari sisi shell, sama sekali
# tidak menyentuh upstream yang dipakai nginx. Kalau IP yang mengunci di
# memory nginx sudah basi, `nc -z` tetap LOLOS padahal halamannya 502.
# Cek seperti itu hanya memberi rasa aman palsu.
#
# Sebagai gantinya, kalau gagal, beide dicek sebagai diagnostik supaya
# kegagalan berikutnya bisa langsung dibaca tanpa perlu investigasi manual.
health-dev:
	@i=1; \
	while [ $$i -le 30 ]; do \
		if $(DEV_COMPOSE) exec -T web sh -c 'wget -q -O /dev/null http://127.0.0.1/up && test -s /var/www/html/public/build/manifest.json'; then \
			echo "[OK] Aplikasi + aset frontend sehat setelah percobaan ke-$$i"; \
			exit 0; \
		fi; \
		if [ $$i -eq 30 ]; then \
			echo "[FAIL] /up atau public/build/manifest.json belum siap dalam 30 percobaan"; \
			echo "--- ps ---"; \
			$(DEV_COMPOSE) ps; \
			echo "--- apakah 'web' bisa resolve 'php'? ---"; \
			$(DEV_COMPOSE) exec -T web getent hosts php 2>/dev/null \
				|| echo "  (gagal: nama 'php' tidak ter-resolve dari web)"; \
			echo "--- IP masing-masing container ---"; \
			$(DEV_COMPOSE) ps -q php web | xargs -r docker inspect \
				-f '{{.Name}} -> {{range .NetworkSettings.Networks}}{{.IPAddress}}{{end}}' 2>/dev/null || true; \
			echo "--- logs node (build aset, 50 baris) ---"; \
			$(DEV_COMPOSE) logs --tail=50 node; \
			echo "--- logs php + web (100 baris terakhir) ---"; \
			$(DEV_COMPOSE) logs --tail=100 php web; \
			exit 1; \
		fi; \
		i=$$((i+1)); \
		sleep 2; \
	done

logs-dev:
	$(DEV_COMPOSE) logs -f --tail=100

ps-dev:
	$(DEV_COMPOSE) ps

down-dev:
	$(DEV_COMPOSE) down
