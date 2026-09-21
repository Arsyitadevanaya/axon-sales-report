# Axon Sales Dashboard

Dashboard BI (Business Intelligence) terpusat & interaktif untuk retailer mobil klasik (classic cars).
Menggantikan dashboard PowerBI statis agar tim sales & manajemen bisa mengambil keputusan berbasis data.

## Tech Stack

| Layer | Teknologi |
|-------|-----------|
| Backend | Laravel 12 (PHP 8.2+) |
| Frontend | Vue 3 + Inertia.js |
| Build | Vite + TailwindCSS |
| Chart | ApexCharts / ECharts |
| Database | MySQL (`classicmodels`) |
| Testing | PHPUnit |

## Struktur

```
├── app/            # Kode aplikasi (controllers, models, services)
├── config/         # Konfigurasi Laravel
├── database/       # Migrations, factories, seeders
├── docs/           # Dokumentasi proyek (PRD, arsitektur, keamanan, dll.)
├── public/         # Entry point (index.php, aset build)
├── resources/      # Frontend: Vue/JS/CSS, views
├── routes/         # Definisi rute
└── tests/          # Unit & feature test
```

## Prasyarat

- PHP 8.2+
- Composer
- Node.js + npm
- MySQL (untuk data `classicmodels`; default `.env.example` memakai sqlite)

## Cara Menjalankan

### 1. Install dependensi

```bash
composer install
npm install
```

### 2. Konfigurasi environment

```bash
copy .env.example .env        # Windows
# cp .env.example .env        # Linux/macOS
php artisan key:generate
```

Ubah `config database` di `.env` sesuai environment (contoh MySQL):

```dotenv
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=classicmodels
DB_USERNAME=root
DB_PASSWORD=
```

### 3. Siapkan database

```bash
php artisan migrate --seed    # membuat tabel + data awal (seeder)
```

### 4. Jalankan aplikasi (development)

```bash
composer run dev
```

Perintah ini menjalankan server, queue, log (Pail), dan Vite secara paralel.
Sekaligus bisa dijalankan manual:

```bash
php artisan serve   # server → http://localhost:8000
npm run dev         # Vite dev server (hot reload)
```

### 5. Build aset produksi

```bash
npm run build
```

### Alternatif satu perintah

```bash
composer run setup   # install, copy .env, key:generate, migrate, npm install & build
```

## Menjalankan Test

```bash
composer run test        # atau: php artisan test
```

## Melihat Dokumen

Dokumentasi lengkap ada di `docs/`:

| Dokumen | Isi |
|---------|-----|
| [docs/PRD.md](docs/PRD.md) | Product Requirements — tujuan, scope, user stories, NFR, tech stack |
| [docs/ARCHITECTURE.md](docs/ARCHITECTURE.md) | Arsitektur, komponen, data flow, deployment topology |
| [docs/SECURITY.md](docs/SECURITY.md) | Requirements keamanan (autentikasi, RBAC, OWASP baseline) |
| [docs/THREAT_MODEL.md](docs/THREAT_MODEL.md) | Threat modeling STRIDE & mitigasi |
| [docs/RISK.md](docs/RISK.md) | Risk register & response plan |

## Melihat Backlog

Backlog dikelola di **GitHub Issues**:

<https://github.com/Arsyitadevanaya/axon-sales-report/issues>

Urutan prioritas & milestone mengacu pada PRD dan dikelola tim per sprint (kanban/Projects).

## Lisensi

Proyek open-source (MIT).
