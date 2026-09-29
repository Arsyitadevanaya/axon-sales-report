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

SHELL := sh.exe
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

# File env untuk semua perintah compose produksi.
#
# Karena file ini dipakai untuk dua keperluan sekaligus, tidak perlu .env
# terpisah di VPS:
#   1. --env-file  -> sumber interpolasi ${APP_DB_*}, ${MYSQL_ROOT_PASSWORD}
#   2. env_file    -> dibaca container lewat docker-compose.prod.yml
ENVFILE := .env.production
PROD    := docker compose -f docker-compose.prod.yml --env-file $(ENVFILE)

.PHONY: help check install import verify setup migrate seed fix quality dev test clean
.PHONY: check-prod deploy health logs-prod ps-prod down-prod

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
	@echo "    make clean       bersihkan cache + build"
	@echo ""
	@echo "  Docker produksi (dipakai deploy.yml di VPS):"
	@echo ""
	@echo "    make check-prod  pastikan $(ENVFILE) lengkap"
	@echo "    make deploy      build + migrate + health check + prune"
	@echo "    make health      cek route /up saja"
	@echo "    make logs-prod   log container produksi"
	@echo "    make ps-prod     status container produksi"
	@echo "    make down-prod   stop produksi (database tetap aman)"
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
#  Docker produksi
#
#  Perintah ini yang dipanggil .github/workflows/deploy.yml lewat `make deploy`.
#  Jadi urutan deploy ada di satu tempat: kalau perlu diubah, cukup ubah
#  target deploy di bawah, bukan di dalam YAML.
#
#  Yang TIDAK ada di sini: git pull. Sinkronisasi kode tetap di deploy.yml,
#  karena `git reset --hard` berbahaya kalau ikut terpakai di laptop.
#
#  Target di bawah butuh `docker compose` v2. Semua perintah memakai
#  --env-file $(ENVFILE) supaya nilai APP_DB_* & MYSQL_ROOT_PASSWORD dibaca dari
#  file yang sama dengan yang dibaca container.
# =============================================================================

# -----------------------------------------------------------------------------
#  check-prod
#  Fail cepat sebelum build 3-5 menit, dengan pesan yang menyebut file & key.
#  APP_KEY wajib: tanpa itu session dan cookie tidak bisa diverifikasi.
#  APP_DB_PASSWORD wajib: compose menolak start mysql tanpa password user app.
# -----------------------------------------------------------------------------
check-prod:
	@test -f '$(ENVFILE)' || { \
		echo "[FAIL] $(ENVFILE) tidak ditemukan."; \
		echo "       Buat dari template, lalu isi nilainya:"; \
		echo "         cp .env.production.example $(ENVFILE)"; \
		exit 1; \
	}
	@for key in APP_KEY APP_DB_PASSWORD MYSQL_ROOT_PASSWORD; do \
		val=$$(grep -E "^$$key=" '$(ENVFILE)' | head -n 1 | cut -d= -f2- | tr -d '"'); \
		if [ -z "$$val" ]; then \
			echo "[FAIL] $$key kosong di $(ENVFILE)"; \
			exit 1; \
		fi; \
	done
	@echo "[OK] $(ENVFILE) lengkap"

# -----------------------------------------------------------------------------
#  deploy — dipanggil deploy.yml
#
#  Yang terjadi:
#    1. check-prod: fail cepat kalau env belum lengkap
#    2. build image (--build) lalu up. Service `migrate` jalan sekali dan
#       compose menunggu sampai selesai sebelum service php & queue start,
#       jadi tidak perlu memanggil `artisan migrate` manual.
#    3. health: route /up harus jawab. Dicek dari dalam compose network supaya
#       tidak bergantung pada port host.
#    4. image lama di-prune supaya disk VPS tidak menumpuk tiap deploy.
#
#  Kalau health gagal, log 100 baris terakhir ikut dicetak supaya jelas apa
#  yang salah tanpa perlu SSH manual.
# -----------------------------------------------------------------------------
deploy: check-prod
	@echo "[==> ] Build + start container produksi"
	@$(PROD) up -d --build --remove-orphans
	@$(MAKE) --no-print-directory health
	@echo "[==> ] Membersihkan image lama"
	@docker image prune -f
	@echo ""
	@echo "[OK] Deploy selesai. Cek: make ps-prod / make logs-prod"

# -----------------------------------------------------------------------------
#  health — retry 30x dengan jeda 2 detik (maks 60 detik).
#  Container yang baru start butuh waktu boot PHP-FPM + cache konfigurasi.
#  route /up ada di bootstrap/app.php (health: '/up'), jadi tidak butuh auth.
# -----------------------------------------------------------------------------
health:
	@i=1; \
	while [ $$i -le 30 ]; do \
		if $(PROD) exec -T web wget -q -O /dev/null http://127.0.0.1/up; then \
			echo "[OK] Aplikasi sehat setelah percobaan ke-$$i"; \
			exit 0; \
		fi; \
		if [ $$i -eq 30 ]; then \
			echo "[FAIL] /up tidak merespons dalam 30 percobaan"; \
			echo "--- ps ---"; \
			$(PROD) ps; \
			echo "--- logs (100 baris terakhir) ---"; \
			$(PROD) logs --tail=100; \
			exit 1; \
		fi; \
		i=$$((i+1)); \
		sleep 2; \
	done

# -----------------------------------------------------------------------------
#  Helper operasional. Tidak dipanggil deploy.yml, tapi dipakai saat debug.
#  down-prod TIDAK memakai -v: volume mysql-data harus aman, mengosongkan
#  database produksi bukan hal yang boleh terjadi karena salah perintah.
# -----------------------------------------------------------------------------
logs-prod:
	$(PROD) logs -f --tail=100

ps-prod:
	$(PROD) ps

down-prod:
	$(PROD) down
