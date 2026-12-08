# Axon Sales Dashboard

Dashboard BI (Business Intelligence) terpusat & interaktif untuk retailer mobil klasik (classic cars).
Menggantikan dashboard PowerBI statis agar tim sales & manajemen bisa mengambil keputusan berbasis data.

## Tech Stack

| Layer | Teknologi |
|-------|-----------|
| Backend | Laravel 12 (PHP 8.2+) |
| Frontend | Vue 3 + Inertia.js |
| Build | Vite + TailwindCSS |
| Komponen UI | PrimeVue 4.5.5 (mode `unstyled`, distyle dengan Tailwind) |
| Chart | Chart.js 4.5.1 (via PrimeVue Chart, lazy-loaded) |
| Ikon | PrimeIcons 8.0.2 |
| Database | MySQL (`classicmodels`) |
| Testing | PHPUnit |

## Struktur

```
.
├── .github/        # CI/CD DevSecOps pipeline (deploy.yml) & Dependabot
├── app/            # Kode aplikasi (controllers, models, services)
├── config/         # Konfigurasi Laravel
├── database/       # Migrations, factories, seeders
├── docker/         # Konfigurasi container: nginx, php-fpm, php.ini, entrypoint
├── docs/           # Dokumentasi proyek (PRD, arsitektur, keamanan, dll.)
├── public/         # Entry point (index.php, aset build)
├── resources/      # Frontend: Vue/JS/CSS, views
├── routes/         # Definisi rute
├── source/         # Dump SQL dataset classicmodels
├── tests/          # Unit & feature test
└── Makefile        # Perintah pengembangan
```

## Prasyarat

- PHP 8.2+ (ekstensi `pdo_mysql`)
- Composer
- Node.js 18+ + npm
- MySQL 8 — server menyala, dan client `mysql` tersedia di PATH
- GNU Make — untuk memakai perintah `make` di bawah

> **Penting:** `.env.example` bawaan memakai `DB_CONNECTION=sqlite`.
> Untuk proyek ini **wajib** diubah ke `mysql`, karena dataset `classicmodels`
> berada di MySQL. Kalau tidak diubah, `migrate` akan membuat database SQLite
> terpisah dan seluruh halaman dashboard akan kosong **tanpa error yang jelas**.

## Cara Menjalankan

Dua langkah pertama dilakukan manual, sisanya otomatis lewat `Makefile`.

### 1. Buat database (manual)

```sql
CREATE DATABASE classicmodels CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
```

### 2. Konfigurasi `.env` (manual)

```bash
copy .env.example .env        # Windows
# cp .env.example .env        # Linux/macOS
```

Ubah di `.env`:

```dotenv
APP_NAME="Axon Sales Dashboard"
APP_URL=http://localhost:8000

DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=classicmodels
DB_USERNAME=root
DB_PASSWORD=
APP_KEY=
```

`DB_USERNAME` / `DB_PASSWORD` sesuaikan dengan MySQL lokal Anda.
`APP_KEY` dibuat otomatis oleh `make install`.

### 3. Setup otomatis

```bash
make setup
```

Urutan yang dijalankan: `composer install` → `npm install` → import dataset
(3.864 baris) → `php artisan migrate` → `php artisan db:seed` →
`data:quality --fix` → `data:quality`.

Aman dijalankan berulang kali. `make import` mengosongkan 8 tabel dataset
sebelum mengimpor ulang; tabel aplikasi seperti `users` tidak disentuh.

Tanpa Makefile, urutan manualnya:

```bash
composer install
npm install
php artisan key:generate
```

Lalu import dataset secara langsung:

```bash
mysql -u root classicmodels -e "SET FOREIGN_KEY_CHECKS=0; DROP TABLE IF EXISTS orderdetails; DROP TABLE IF EXISTS payments; DROP TABLE IF EXISTS employees; DROP TABLE IF EXISTS customers; DROP TABLE IF EXISTS offices; DROP TABLE IF EXISTS orders; DROP TABLE IF EXISTS productlines; DROP TABLE IF EXISTS products;"
mysql -u root --default-character-set=utf8mb4 < source/axon_sales_mysql.sql
```

Baris `DROP TABLE` itu wajib, bukan opsional. Dump hanya aman diimport ke
database yang belum punya 8 tabel dataset: di dalam dump, `employees` dibuat
lebih dulu lalu menunjuk FK ke `offices`. Kalau `offices` sudah ada dari import
sebelumnya dengan charset `utf8mb4`, FK `latin1` ke `utf8mb4` itu ditolak MySQL
dengan `ERROR 3780 ... are incompatible`.

Teruskan:

```bash
php artisan migrate --force
php artisan db:seed --force
php artisan data:quality --fix
```

> **Dataset wajib diimpor.** `php artisan migrate` hanya membuat tabel
> aplikasi (`users`, `cache`, `sessions`, dll) — **bukan** tabel `customers`,
> `orders`, `payments`, dan 5 tabel bisnis lainnya. Tanpa import, login berhasil
> tetapi semua angka dan chart kosong.

### 4. Jalankan aplikasi (development)

```bash
make dev
```

Buka <http://localhost:8000>. Tekan `Ctrl+C` untuk menghentikan server, queue,
dan Vite sekaligus.

Tanpa Makefile:

```bash
composer run dev:win   # Windows
composer run dev       # Linux/macOS
```

> **Windows tidak bisa memakai `composer run dev`.** Perintah itu menjalankan
> `php artisan pail`, yang membutuhkan ekstensi `pcntl` yang tidak tersedia di
> Windows, sehingga gagal dengan:
> `RuntimeException: The [pcntl] extension is required to run Pail.`
> Di Windows gunakan `composer run dev:win`, yang menjalankan server, queue, dan
> Vite tanpa Pail.

### 5. Build aset produksi

```bash
npm run build
```

## Menjalankan dengan Docker

Docker Desktop (Windows/macOS) atau Docker Engine + Compose v2 (Linux). Satu
perintah ini menggantikan seluruh langkah 1-4 di atas: PHP, MySQL, import
dataset, migration, seeder, dan Vite dijalankan di dalam container.

```bash
copy .env.example .env        # Windows — hanya supaya APP_KEY ikut terbawa
docker compose up -d --build
```

Buka <http://localhost:8000>, login `admin@axon.test` / `password`.

| Service | Port host | Tugas |
|---------|-----------|-------|
| `web` | 8000 | Nginx, satu-satunya service yang terekspos |
| `php` | — | PHP 8.2 FPM, aplikasi |
| `queue` | — | `queue:work` (queue & session di database) |
| `node` | — | Build aset Vite (`docker/node-entrypoint.sh`) sebelum `web` start |
| `mysql` | `127.0.0.1:3307` | MySQL 8, hanya terikat ke localhost dan network `backend` |

```bash
docker compose logs -f php          # log aplikasi
docker compose exec php bash        # shell di dalam container
docker compose exec php php artisan test
docker compose exec php ./vendor/bin/pint
docker compose exec php php artisan data:quality   # cek 3.864 baris dataset
docker compose down                 # stop
docker compose down -v              # stop + HAPUS database, vendor, node_modules
```

Yang perlu diketahui:

- **Dataset diimpor sendiri.** Dump `source/axon_sales_mysql.sql` dipetakan ke
  `/docker-entrypoint-initdb.d/`, jadi MySQL mengimpornya saat volume
  `mysql-data` pertama kali dibuat. Karena itu `docker compose down -v`
  menghapus database — setelah itu `up` mengimpor ulang dari nol.
- **`vendor` dan `node_modules` pakai named volume**, bukan bind mount:
  ribuan file di bind mount Windows/Linux sangat lambat. Isi volume diambil
  dari image saat pertama kali dipakai, jadi `composer install` & `npm install`
  tidak perlu dijalankan manual.
- **Kredensial container terpisah dari `.env`.** Compose memakai
  `APP_DB_*` / `MYSQL_ROOT_PASSWORD` supaya tidak bentrok dengan `DB_*` milik
  MySQL lokal. Semuanya bisa ditimpa dari `.env`, misalnya
  `APP_PORT_HOST=8080`.
- **HMR** menulis `public/hot`. Vite di dalam container hanya bisa bind ke
  `0.0.0.0`, jadi `VITE_DEV_HOST` (default `localhost`) dipakai untuk menulis
  alamat yang benar-benar bisa dibuka browser. Kalau diakses dari komputer lain
  di jaringan, set `VITE_DEV_HOST=192.168.x.x` dan publish ulang port 5173.
- **`user: 1000:1000`** di service `php`/`queue` supaya file yang dibuat
  (`storage/logs`, `bootstrap/cache`) milik user host, bukan root. Di Windows
  nilai ini diabaikan.

### Deployment ke VPS — development-first

Fase sekarang mengirim branch `development` ke VPS dengan **stack development**
(`docker-compose.yml`). Cukup `.env` biasa — tidak butuh file env produksi.
Hasil tampil di `http://<IP>:8000` (login `admin@axon.test` / `password`).

```bash
cd ~/axon-sales-report
cp .env.example .env        # entry point mengisi APP_KEY otomatis bila kosong
make deploy-dev             # build + up + health check
```

`make deploy-dev` = `docker compose -f docker-compose.yml up -d --build` + health
check `GET /up` (retry 30×2 detik).

Pipeline **DevSecOps CI/CD** di [.github/workflows/deploy.yml](.github/workflows/deploy.yml)
berjalan otomatis pada `push` dan `pull_request` ke branch `development`:

1. **Secret Scan** (`gitleaks/gitleaks-action@v2`) — memindai kebocoran secret di riwayat commit.
2. **Dependency Audit (SCA)** — `composer audit --locked` & `npm audit --audit-level=high` (didukung [Dependabot](.github/dependabot.yml)).
3. **SAST** (Semgrep `p/security-audit`) — menghasilkan artifact `semgrep-report`.
4. **Dockerfile Lint** (Hadolint) — memvalidasi `Dockerfile`.
5. **Container Scan & SBOM** (Trivy) — memindai image `axon-sales-report:scan` (`HIGH,CRITICAL`) dan menghasilkan artifact `sbom-cyclonedx`.
6. **Automated Tests** (`php artisan test`) — PHPUnit (SQLite `:memory:`) dan menghasilkan artifact `phpunit-report`.
7. **Continuous Deployment (CD)** — hanya berjalan pada `push` ke `development` (atau `workflow_dispatch`) setelah seluruh gate selesai, lalu menjalankan `make deploy-dev` di VPS.

Perlu diingat: `docker-compose.yml` mengisolasi service ke network `frontend` (`web`, `node`, `php`)
dan `backend` (`mysql`, `queue`, `php`), serta mem-bind port `127.0.0.1:8000` dan `127.0.0.1:3307`
agar akses publik hanya lewat reverse proxy Nginx host (HTTPS).

> **`git fetch` + `git reset --hard` tetap di deploy.yml, bukan di Makefile.**
> Kalau ikut dipindah ke Makefile, `make deploy-dev` di laptop development
> akan menghapus semua pekerjaan yang belum di-commit.

> `route:cache` sengaja tidak dipakai: `routes/web.php` masih memuat closure,
> dan `route:cache` gagal pada closure. `config:cache` dan `view:cache` tetap
> dijalankan saat container start.

## Komponen UI (PrimeVue)

PrimeVue dipasang dalam mode **`unstyled`**: PrimeVue hanya memberi logika
(sorting, filter, pagination, keyboard, ARIA) dan **nol CSS**. Tampilan
sepenuhnya ditulis dengan kelas Tailwind lewat prop `pt` (pass-through).

Konfigurasinya ada di `resources/js/plugins/primevue.js`.

Dua aturan yang wajib diikuti:

1. **Import per-file, jangan daftar global.** Menulis `app.component('DataTable', DataTable)`
   di `app.js` menarik seluruh komponen ke bundle utama dan membengkakkan setiap
   halaman — diukur, bundle utama naik dari 330 kB ke 1.078 kB. Import di dalam
   setiap `.vue` sesuai yang dipakai:

   ```js
   import DataTable from 'primevue/datatable';
   import Column from 'primevue/column';
   ```

2. **Komponen tampil polos sampai `pt` diisi.** Di mode unstyled, `DataTable`
   atau `Select` akan terlihat seperti HTML mentah. Itu normal, bukan bug —
   styling ditambahkan per komponen saat halaman dibangun.

Chart.js tidak ikut terpasang di bundle utama; PrimeVue memuatnya lewat dynamic
import sehingga hanya diunduh saat ada chart yang benar-benar dirender.

## Perintah Makefile

Jalankan `make help` untuk daftar lengkap.

| Perintah | Fungsi |
|----------|--------|
| `make setup` | install + import dataset + migrate + seed + cek data |
| `make dev` | jalankan server + queue + vite |
| `make check` | pastikan `.env` sudah benar (wajib MySQL) |
| `make install` | `composer install` + `npm install` + `key:generate` |
| `make import` | import dataset saja, aman diulang |
| `make verify` | pastikan dataset berisi 3.864 baris |
| `make migrate` | `php artisan migrate --force` |
| `make seed` | `php artisan db:seed --force` |
| `make fix` | TRIM + konversi charset ke utf8mb4 |
| `make quality` | cek kualitas data |
| `make test` | jalankan test |
| `make clean` | bersihkan cache + build artifact |
| `make deploy-dev` | build + start stack development + health check (dipakai deploy.yml) |
| `make health-dev` | cek `/up` stack development saja (retry 30×2 detik) |
| `make logs-dev` | stream log container stack development |
| `make ps-dev` | status container stack development |
| `make down-dev` | stop stack development (tanpa menghapus database) |

## Menjalankan Test

```bash
make test                  # atau: php artisan test
composer run test
```

## Catatan tentang dataset

- Sumber data: `source/axon_sales_mysql.sql`.
- **Jangan mengimpor dump manual ke database yang sudah berisi data.** Isi dump
  memuat `DROP TABLE IF EXISTS` untuk 8 tabel dataset, dan `USE classicmodels`
  yang mengabaikan database tujuan.
- Dump masuk dengan charset `latin1`. Konversi ke `utf8mb4` dilakukan oleh
  migration `..._convert_classicmodels_to_utf8mb4`, atau oleh `make fix`.
- Angka acuan untuk seluruh dokumentasi diambil dari dataset **setelah**
  dibersihkan. Rinciannya ada di [docs/DATA_PIPELINE.md](docs/DATA_PIPELINE.md).

## Melihat Dokumen

Dokumentasi lengkap ada di `docs/`:

| Dokumen | Isi |
|---------|-----|
| [docs/PRD.md](docs/PRD.md) | Product Requirements — tujuan, scope, user stories, NFR, tech stack |
| [docs/ARCHITECTURE.md](docs/ARCHITECTURE.md) | Arsitektur, komponen, data flow, deployment topology |
| [docs/DATA_PIPELINE.md](docs/DATA_PIPELINE.md) | Pipeline data `classicmodels`, normalisasi charset & kualitas data |
| [docs/SETUP.md](docs/SETUP.md) | Panduan setup & environment pengembangan |
| [docs/SECURITY.md](docs/SECURITY.md) | Requirements keamanan (autentikasi, RBAC, OWASP baseline, DevSecOps CI) |
| [docs/SECURITY-FIXES.md](docs/SECURITY-FIXES.md) | Catatan hardening server VM, SSH, firewall, dan backup DB |
| [docs/THREAT_MODEL.md](docs/THREAT_MODEL.md) | Threat modeling STRIDE & mitigasi |
| [docs/RISK.md](docs/RISK.md) | Risk register & response plan |

## Melihat Backlog

Backlog dikelola di **GitHub Issues**:

<https://github.com/Arsyitadevanaya/axon-sales-report/issues>

Urutan prioritas & milestone mengacu pada PRD dan dikelola tim per sprint (kanban/Projects).

## Lisensi

Proyek open-source (MIT).
