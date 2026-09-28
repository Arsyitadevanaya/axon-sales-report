# SETUP — Panduan Setup Environment (Axon Sales Dashboard)

| Field | Nilai |
|-------|-------|
| Versi | 1.1 |
| Status | Runbook setup developer |
| Referensi | PRD (tech stack), ARCHITECTURE.md §4, SECURITY.md (SEC-01..10) |
| Target pembaca | Developer baru yang join proyek |
| Dokumen terkait | `docs/DATA_PIPELINE.md` (detail import & pembersihan data) |

Dokumen ini berisi langkah setup dari nol sampai aplikasi bisa dijalankan di mesin lokal.
Untuk arsitektur & desain, baca `docs/ARCHITECTURE.md`. Untuk detail pipeline data
(temuan anomali, keputusan desain, jebakan teknis), baca `docs/DATA_PIPELINE.md`.

---

## 0. Ringkasan Status Setup

| Komponen | Versi / Status | Keterangan |
|----------|----------------|------------|
| PHP | 8.2.32 (ZTS) | ✅ Terpasang via Laragon |
| Composer | 2.10.2 | ✅ Terpasang |
| Node.js | v22.19.0 | ✅ Terpasang |
| npm | 10.9.3 | ✅ Terpasang |
| Laravel Framework | 12.69.2 | ✅ `vendor/` terinstall |
| MySQL | 8.4.3 (Laragon) | ✅ Berjalan |
| Ext `pdo_mysql` | — | ✅ Ada |
| Ext `redis` | — | ❌ Tidak ada (lihat Fase 5) |
| Dataset `classicmodels` | 3.864 baris / 8 tabel | ✅ Terimport & dibersihkan |
| Tabel aplikasi | users, cache, jobs, sessions, password_reset_tokens | ✅ Ter-migrate |
| Kolom `role` + user seed | admin / analyst / viewer | ✅ Ter-seed |
| Auth + RBAC middleware | — | ❌ Belum ada (lihat Fase 3) |
| Vue 3 + Inertia | — | ❌ Belum ada (lihat Fase 3) |
| Kode domain (model/service/controller) | — | ❌ Belum ada |
| `docs/TEST_PLAN.md` | — | ❌ Belum ada |

> **Ringkas:** database siap pakai & bersih. Yang belum adalah auth, RBAC, dan seluruh
> kode aplikasi. Lihat `php artisan data:quality` untuk memastikan dataset bersih.

---

## 1. Prasyarat (harus tersedia sebelum mulai)

| Kebutuhan | Cara cek | Keterangan |
|------------|----------|------------|
| PHP 8.2+ | `php -v` | Wajib `pdo_mysql` aktif |
| Composer 2.x | `composer --version` | Dependency PHP |
| Node.js 20+ | `node -v` | Dependency frontend |
| npm 10+ | `npm -v` | Package manager frontend |
| MySQL 8.x | `mysql --version` | Database `classicmodels` |
| Laragon | — | Digunakan untuk menjalankan MySQL lokal di Windows |
| Git | `git --version` | Version control |
| Docker (opsional) | `docker --version` | Hanya untuk containerization (SEC-27) |

Cek ekstensi PHP yang wajib:
```powershell
php -m | Select-String -Pattern 'pdo_mysql|mbstring|openssl|tokenizer|xml|curl'
```
Jika `pdo_mysql` tidak muncul, aktifkan di `php.ini`:
```ini
extension=pdo_mysql
extension=mysqli
```

---

## 2. Fase 1 — Dependency Node & Konfigurasi Aplikasi

### 2.1 Install dependency frontend
```powershell
npm install
```
Menghasilkan folder `node_modules/`. Tanpa ini `npm run dev` / `npm run build` gagal.

### 2.2 Konfigurasi `.env`

Pastikan `.env` sudah ada. Jika belum:
```powershell
copy .env.example .env
php artisan key:generate
```

Ubah nilai dasar:
```dotenv
APP_NAME="Axon Sales Dashboard"
APP_ENV=local
APP_DEBUG=true
APP_URL=http://localhost:8000
```

> `APP_DEBUG=true` hanya untuk lokal. Di staging/production wajib `false` (SEC-25, TM-24).

### 2.3 Verifikasi
```powershell
npm run build
```
Jika berhasil, folder `public/build/` terisi dan `.env` sudah valid.

---

## 3. Fase 2 — Database MySQL (`classicmodels`)

Dataset sudah tersedia di repo pada `source/axon_sales_mysql.sql` (205 KB).
Seluruh perintah di bawah ini sudah diotomatisasi oleh `setup.ps1` — bagian ini
menjelaskan apa yang terjadi di baliknya.

### 3.1 Cara tercepat (sangat disarankan)

```powershell
.\setup.ps1
```

Skrip menjalankan: cek prasyarat → siapkan `.env` → `composer install` →
`npm install` → import dataset → `migrate` → `seed` → `data:quality`.

Untuk memuat ulang dataset dari nol:

```powershell
.\setup.ps1 -Reset
```

### 3.2 Jalankan MySQL
1. Buka aplikasi **Laragon**.
2. Klik **Start All** (atau `net start mysql`).
3. Verifikasi: `mysql -u root -e "SELECT VERSION();"`

### 3.3 Import dump

Dump sudah memuat `CREATE DATABASE` + `USE` sendiri, jadi perintahnya cukup satu baris:

```powershell
cmd /c 'mysql -u root --default-character-set=utf8mb4 < "source\axon_sales_mysql.sql"'
```

> **Jangan pakai `mysql < file` langsung di PowerShell.** Operator `<` hanya ada di
> Command Prompt/Bash; PowerShell akan menolak dengan
> `The '<' operator is reserved for future use`. Bungkus dengan `cmd /c`.

> ### ⚠️ Dump ini destruktif — jangan import manual ke database yang sudah ada
>
> Baris 28 dan 32 di dalam dump:
>
> ```sql
> USE `classicmodels`;               -- baris 28: nama DB dipaksa, abaikan argumen
> DROP TABLE IF EXISTS `customers`;  -- baris 32, plus 7 tabel lain
> ```
>
> - `USE` mengabaikan nama database di baris perintah. `mysql scratch < dump`
>   tetap menulis ke `classicmodels`. Nama database tidak bisa diganti tanpa
>   mengedit dump, yang dilarang `ARCHITECTURE.md` §5.
> - `DROP TABLE` berjalan **sebelum** error apa pun. Import ke database terisi
>   akan menghapus tabel lama tanpa peringatan dan tanpa backup.
> - Bila import gagal di tengah, tabel yang sudah di-drop **tidak kembali**.
>   Terjadi saat penulisan dokumen ini diuji: `employees` (23 baris) hilang,
>   `customers` kembali ke latin1 mentah. Satu-satunya pemulihan adalah
>   `setup.ps1 -Reset`.
>
> Selalu pakai `setup.ps1`. Jangan pernah mengombinasikan dump dengan
> `php artisan migrate:fresh` pada database yang sama — `migrate:fresh`
> menghapus tabel **setelah** import, membuang seluruh hasil import.

#### Dua jebakan saat import

**a) Database harus benar-benar kosong.** Dump tidak bisa di-import ulang di atas
database yang sudah ada. Tabel lama yang sudah `utf8mb4` akan bentrok dengan
`CREATE TABLE` baru yang `latin1` + foreign key, dan MySQL menolak dengan:

```
ERROR 3780: Referencing column 'officeCode' and referenced column 'officeCode'
in foreign key constraint 'employees_ibfk_2' are incompatible
```

Karena itu `setup.ps1 -Reset` selalu menghapus database lebih dulu sebelum import.

**b) Verifikasi jumlah baris.** Import yang terputus diam-diam menghasilkan
database setengah jadi. `setup.ps1` mengecek total baris dan gagal keras bila
tidak tepat **3864**:

```powershell
mysql -u root classicmodels -e "SELECT 'customers' AS tabel, COUNT(*) AS n FROM customers
UNION ALL SELECT 'employees',COUNT(*) FROM employees
UNION ALL SELECT 'offices',COUNT(*) FROM offices
UNION ALL SELECT 'orderdetails',COUNT(*) FROM orderdetails
UNION ALL SELECT 'orders',COUNT(*) FROM orders
UNION ALL SELECT 'payments',COUNT(*) FROM payments
UNION ALL SELECT 'productlines',COUNT(*) FROM productlines
UNION ALL SELECT 'products',COUNT(*) FROM products;"
```

| Tabel | Baris |
|-------|-------|
| customers | 122 |
| employees | 23 |
| offices | 7 |
| orderdetails | 2.996 |
| orders | 326 |
| payments | 273 |
| productlines | 7 |
| products | 110 |
| **Total** | **3.864** |

> **Catatan tabel `vendors`:** dump tidak memuat tabel `vendors`. Analisis vendor
> memakai kolom `products.productVendor`. Lihat `docs/PRD.md` §4.

### 3.4 Arahkan Laravel ke MySQL

`.env`:
```dotenv
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=classicmodels
DB_USERNAME=root
DB_PASSWORD=
```

Verifikasi: `php artisan db:show`

### 3.5 Membersihkan dataset (otomatis lewat migration)

Import mentah menghasilkan 2 masalah yang **wajib** dibersihkan sebelum
dashboard dibangun. Keduanya sudah diimplementasikan sebagai migration, jadi
`php artisan migrate` menanganinya otomatis:

| Migration | Operasi |
|-----------|---------|
| `2026_09_28_000001_trim_classicmodels_text_columns` | `TRIM()` pada seluruh kolom char/varchar/text |
| `2026_09_28_000002_convert_classicmodels_to_utf8mb4` | `ALTER TABLE … CONVERT TO CHARACTER SET utf8mb4` |

> Angka baseline diambil dari database **setelah** kedua migration ini selesai.
> Jangan pernah mencatat angka dari database yang masih mentah — hasilnya
> berbeda (contoh: 24 negara vs 23). `docs/DATA_PIPELINE.md` §8.2.

#### Temuan anomali yang sudah terverifikasi

| Temuan | Jumlah | Perbaikan |
|--------|--------|-----------|
| Spasi berlebih di tepi, 7 kolom (terbesar `customers.contactFirstName`) | 52 baris | Diperbaiki TRIM |
| Tabel 8 tabel ber-charset `latin1_swedish_ci` padahal file UTF-8 | 8 tabel | Diperbaiki konversi |
| Spasi ganda **di tengah** nilai | 10 baris / 3 kolom | **Tidak** diperbaiki — `TRIM()` tidak menyentuh spasi internal |

> **Angka baseline tidak boleh diambil dari dokumen.** `Axon SQL (1).sql` adalah
> file latihan, bukan spesifikasi. Semua angka acuan harus diturunkan dari
> database **setelah** `data:quality` keluar bersih. Lihat `docs/DATA_PIPELINE.md` §8.2.
| Nilai `NULL` (`state`, `shippedDate`, `reportsTo`, dst) | — | Sengaja, **jangan** diubah |

> `docs/PRD.md` §11 hanya menyebut anomali `country`. Kenyataannya 7 kolom
> terdampak, dan `contactFirstName` adalah yang terbesar (44 dari 122 customer).
> PRD perlu diperbarui. Rincian lengkap di `docs/DATA_PIPELINE.md`.

#### Dua jebakan teknis yang sudah ditangani

**a) Deteksi spasi wajib `BINARY`.** `latin1_swedish_ci` bertipe `PAD SPACE` —
artinya spasi trailing dianggap tidak signifikan saat perbandingan. Karena itu:

```sql
-- SALAH: selalu mengembalikan 0 baris, apa pun isinya
SELECT * FROM customers WHERE country <> TRIM(country);

-- BENAR: membandingkan byte per byte
SELECT * FROM customers WHERE BINARY country <> BINARY TRIM(country);
```

`php artisan data:quality` sudah memakai bentuk kedua.

**b) Konversi charset butuh `FOREIGN_KEY_CHECKS=0`.** Mengubah charset satu
tabel saja membuat FK ke tabel yang belum dikonversi jadi tidak kompatibel
(error 3780). `App\Services\DataCleaner` membungkus loop konversi
dengan `SET FOREIGN_KEY_CHECKS = 0`.

### 3.6 Verifikasi kebersihan data

```powershell
php artisan data:quality
```

Keluarannya menampilkan jumlah baris per tabel, status encoding, status spasi
berlebih, dan **exit code non-nol** bila ada masalah — berguna di CI.
Tersedia juga `--json` untuk machine-readable output.

Bila perlu membersihkan ulang tanpa menjalankan migration (mis. dump diperbarui
lalu diimport di atas database yang sudah ada):

```powershell
php artisan data:quality --fix
```

`--fix` menjalankan TRIM + konversi charset yang sama persis dengan migration,
dan aman dipanggil berkali-kali karena sifatnya idempoten.

---

## 4. Fase 3 — Auth, RBAC, Vue 3 + Inertia

Fase ini menghasilkan pondasi untuk seluruh requirement **SEC-01 s.d. SEC-10**
(auth, rate-limit, RBAC, default-deny).

### 4.1 Install Breeze dengan stack Vue
```powershell
composer require laravel/breeze --dev
php artisan breeze:install vue
```
Saat prompted:
- **Dark mode** → `yes`
- **Testing framework** → `PHPUnit`

Perintah ini akan membuat:
- Route auth (`/login`, `/register`, `/logout`) dan regenerate session (SEC-03, SEC-04)
- Controller `Auth/*`
- `resources/js/Pages/` (Welcome, Auth, Dashboard)
- Layout + komponen UI dasar
- Rate-limit default Laravel pada route auth (SEC-02)

### 4.2 Install dependency frontend tambahan
```powershell
npm install
```

### 4.3 Jalankan migration
```powershell
php artisan migrate
```
Membuat tabel: `users`, `cache`, `jobs`, `sessions` (+ tabel lain bila ada).

### 4.4 Verifikasi
```powershell
npm run dev
```
Buka `http://localhost:8000/register`, daftarkan satu akun, lalu login.

### 4.5 Yang masih harus dikerjakan manual (belum otomatis)

Breeze hanya memberi autentikasi dasar. Status per item:

| Item | Requirement | Status |
|------|-------------|--------|
| Kolom `role` di tabel `users` | SEC-06 | ✅ `2026_09_28_000003_add_role_to_users_table` + enum `App\Enums\Role` |
| Seeder user per role | SEC-20 | ✅ `RoleSeeder` → `admin@axon.test`, `analyst@axon.test`, `viewer@axon.test` |
| Matrix akses per role | SEC-07, SEC-08 | ❌ `config/roles.php` + middleware `role:` belum ada |
| Rate-limit login kustom | SEC-02 | ❌ Custom `RateLimiter` belum ada |
| Audit log | SEC-21 | ❌ Tabel `audit_logs` + listener belum ada |
| Default-deny route | SEC-09 | ❌ Group `auth` + `role:` di `routes/web.php` belum ada |
| Halaman dashboard kosong | — | ❌ Ganti `Dashboard.vue` dengan halaman `Overview` |

> **Peringatan:** middleware RBAC belum ada. Sampai itu dikerjakan, ketiga role
> hanya berbeda di kolom database — belum ada pembatas akses di aplikasi
> (SEC-07 mensyaratkan enforce di backend). Jangan dianggap selesai.

---

## 5. Fase 4 — Dependency Domain (Analytics & Export)

### 5.1 Backend (composer)
```powershell
composer require maatwebsite/excel openspout/openspout
```
| Paket | Fungsi | Referensi |
|-------|--------|-----------|
| `maatwebsite/excel` | Export Excel | PB-30 |
| `openspout/openspout` | Export CSV/Excel streaming (memory-friendly) | PB-30, TM-19 |

> Ekspor wajib memakai stream/chunk agar tidak habis memory untuk data besar (TM-19),
> dan wajib melakukan sanitasi formula (`=`, `+`, `-`, `@`) untuk mencegah CSV injection (TM-18).

### 5.2 Frontend (npm)
```powershell
npm install apexcharts vue3-apexcharts
```
Chart: `apexcharts` (Line/Bar/Pie) sesuai ARCHITECTURE §2.

### 5.3 Export PDF (opsional, sesuai PRD §4)
```powershell
composer require barryvdh/laravel-dompdf
```

---

## 6. Fase 5 — Cache & Session

ARCHITECTURE §1 mensyaratkan cache agregat dengan TTL + invalidasi.
⚠️ **Extensi `redis` tidak ada di PHP lokal Anda** (`php -m` tidak menampilkan `redis`).
Pilih salah satu opsi:

### Opsi A — Database cache (paling mudah, tanpa tambahan)
```dotenv
CACHE_STORE=database
SESSION_DRIVER=database
QUEUE_CONNECTION=database
```
Cocok untuk development. Tabel `cache` & `sessions` sudah dibuat migration.

### Opsi B — Redis via Predis (tanpa rebuild PHP, rekomendasi)
```powershell
composer require predis/predis
```
```dotenv
REDIS_CLIENT=predis
REDIS_HOST=127.0.0.1
REDIS_PASSWORD=null
REDIS_PORT=6379
CACHE_STORE=redis
SESSION_DRIVER=redis
```
Jalankan Redis dari Laragon (modul **Redis**), lalu:
```powershell
php artisan config:clear
```

### Opsi C — phpredis (perlu rebuild/reinstall PHP)
Aktifkan `extension=redis` di `php.ini`, lalu:
```dotenv
REDIS_CLIENT=phpredis
```

> Session di Redis wajib untuk horizontal scaling (ARCHITECTURE §6).
> Opsi A tidak cocok untuk production.

---

## 7. Menjalankan Aplikasi

### Cara cepat (semua service sekaligus)
```powershell
composer run dev
```
Menjalankan parallel: web server, queue worker, log viewer (Pail), Vite dev server.

### Cara manual (untuk debug)
```powershell
php artisan serve     # http://localhost:8000
npm run dev           # Vite + hot reload
```

### Build produksi ( lokal)
```powershell
npm run build
php artisan optimize
```

### Menjalankan test
```powershell
composer run test
# atau
php artisan test
```

---

## 8. Checklist Verifikasi Akhir

Centang semua sebelum menyatakan setup selesai:

| # | Perintah / Cek | Ekspektasi |
|---|----------------|------------|
| 1 | `php -v` | PHP ≥ 8.2 |
| 2 | `composer --version` | Composer 2.x |
| 3 | `node -v` | Node ≥ 20 |
| 4 | `mysql -u root -e "SELECT VERSION();"` | MySQL 8.x jalan |
| 5 | `php artisan db:show` | Koneksi ke `classicmodels` OK |
| 6 | `php artisan migrate:status` | Semua migration `Ran` |
| 7 | `php artisan data:quality` | Encoding bersih, spasi tepi bersih, exit code 0 |
| 8 | `npm run build` | Build sukses, `public/build/` terisi |
| 9 | `php artisan test` | Test hijau |
| 10 | `vendor\bin\pint --test` | `{"result":"passed"}` |
| 11 | `mysql -u root classicmodels -e "SELECT email, role FROM users;"` | 3 user: admin/analyst/viewer |
| 12 | Buka `http://localhost:8000/login` | Form login tampil *(setelah Breeze terpasang)* |
| 13 | Login memakai `admin@axon.test` | Masuk ke dashboard *(setelah Breeze terpasang)* |

---

## 9. Troubleshooting

| Gejala | Penyebab | Solusi |
|--------|----------|--------|
| `Class "PDO" not found` | Extensi PHP tidak aktif | Aktifkan `pdo_mysql` di `php.ini`, restart Laragon |
| `SQLSTATE[HY000] [2002]` | MySQL belum jalan | Jalankan Laragon → Start All |
| `Access denied for user 'root'` | Password MySQL berbeda | Kosongkan `DB_PASSWORD` atau isi password Laragon Anda |
| `Unknown database 'classicmodels'` | Database belum dibuat | `.\setup.ps1` |
| `The '<' operator is reserved for future use` | Redirection `<` di PowerShell | Bungkus: `cmd /c 'mysql -u root < "file.sql"'` |
| `ERROR 3780 ... foreign key ... are incompatible` | Import ulang di atas DB yang sudah ada | `.\setup.ps1 -Reset` (database harus kosong) |
| `Vite manifest not found` | `npm run build` belum dijalankan | Jalankan `npm install && npm run build` |
| Halaman putih tanpa styling | CSS belum di-build | `npm run dev` atau `npm run build` |
| `Class "Predis\Client" not found` | Predis belum terinstall | `composer require predis/predis` |
| `Connection refused` (Redis) | Redis server belum jalan | Start modul Redis di Laragon |
| `419 Page Expired` | Session/cookie kadaluwarsa | `php artisan config:clear`, cache browser |

Perintah bersih yang sering menolong:
```powershell
php artisan optimize:clear
Remove-Item -Recurse -Force node_modules, public\build, vendor
composer install
npm install
npm run build
```

---

## 10. Langkah Setelah Setup (di luar lingkup runbook ini)

Setup di atas hanya membuat lingkungan siap. Berikut pekerjaan berikutnya:

| Area | Deliverable | Status | Referensi |
|------|-------------|--------|-----------|
| Tabel classicmodels | 8 tabel terimport | ✅ | ARCHITECTURE §5 |
| Pembersihan data | `DataCleaner` + 2 migration | ✅ | RSK-03 |
| Verifikasi data | `php artisan data:quality` | ✅ | RSK-03 |
| Kolom `role` + enum | `App\Enums\Role` + migration | ✅ | SEC-06 |
| User seed per role | `RoleSeeder` | ✅ | SEC-20 |
| Model Eloquent 8 tabel | `app/Models/*` | ❌ | ARCHITECTURE §5 |
| `QueryService` terpusat | `app/Services/QueryService.php` | ❌ | ARCHITECTURE §7 |
| `ExportService` | `app/Services/ExportService.php` | ❌ | PB-30, PB-31 |
| Middleware RBAC | `app/Http/Middleware/*` | ❌ | SEC-07, SEC-08, SEC-09 |
| Rate-limit login | custom `RateLimiter` | ❌ | SEC-02 |
| Audit log | tabel + listener | ❌ | SEC-21 |
| Auth (Breeze + Inertia) | route & halaman auth | ❌ | SEC-01..05 |
| Halaman Vue analitik | `resources/js/Pages/*` | ❌ | PB-17..26 |
| Komponen UI | KPI card, DataTable, chart | ❌ | PB-12..15, PB-27..29 |
| Baseline query bersih | validasi angka | ❌ | RSK-04, `DATA_PIPELINE.md` §8.2 |
| CI/CD | `.github/workflows/*` | ❌ | SEC-15, SEC-16, SEC-28 |
| Docker | `Dockerfile`, `docker-compose.yml` | ❌ | SEC-27, SEC-28 |
| Test suite | Feature/E2E | ❌ | PRD §6 (coverage ≥ 70%) |
| Header keamanan | CSP, HSTS, X-Frame-Options | ❌ | SEC-18 |
| `docs/TEST_PLAN.md` | dokumen uji | ❌ | PRD §10 |

## 11. Penyimpangan dari dokumen (perlu dikoreksi di docs)

Temuan selama setup yang **belum tercermin** di dokumen:

| Temuan | Dokumen | Seharusnya |
|--------|---------|------------|
| Tidak ada tabel `vendors` | `PRD.md` §4 memasukkan modul Vendor | Turunkan ke `products.productVendor` |
| Anomali spasi di 7 kolom, bukan hanya `country` | `PRD.md` §11 hanya menyebut `country` | Sebutkan `contactFirstName` (terbesar, 44 baris) |
| Tabel dibuat oleh import dump, bukan migration | `ARCHITECTURE.md` §5 "migration membuat tabel dari nol" | Sinkronkan dengan implementasi |
| `Axon SQL (1).sql` bukan spesifikasi, melainkan file latihan | `PRD.md` §11 menjadikannya acuan | Tandai sebagai bahan soal; **angka acuan berasal dari dataset yang sudah dibersihkan** (`DATA_PIPELINE.md` §8.2) |
| Dua query baseline tidak bisa dijalankan via PDO (`delimiter`) | belum dicatat | Hindari di query terotomasi |
| Modul Order Fulfillment & Inventory/Unsold tidak punya baseline | `PRD.md` §4 | Turunkan angka dari dataset bersih |
| Dump destruktif: `USE classicmodels` + `DROP TABLE` | belum dicatat | Wajib lewat `setup.ps1`; jangan import manual (`DATA_PIPELINE.md` §5.2) |
| Spasi ganda internal: 10 baris / 3 kolom | belum dicocat | Sudah didokumentasikan, tidak diperbaiki otomatis (`DATA_PIPELINE.md` §6.1) |
