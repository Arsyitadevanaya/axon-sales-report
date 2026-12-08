# ARCHITECTURE — Architecture & Data Flow (Axon Sales Dashboard)

| Field | Nilai |
|-------|-------|
| Versi | 3.0 (2026-10-06) |
| Status | Single source of truth teknis; diselaraskan dengan kondisi deploy aktual |
| Referensi | PRD (tech stack & NFR), SECURITY.md, THREAT_MODEL.md (TM-xx), DATA_PIPELINE.md |

## 1. Gambaran Arsitektur

Monolith modular Laravel (BE) + SPA Vue di-render via Inertia, disajikan dari server yang sama —
tanpa API gateway terpisah. Aplikasi bersifat **read-only dashboard**: tidak ada modul
export maupun import file, hanya menampilkan grafik, chart, dan tabel.

```mermaid
flowchart LR
    Browser["Browser (Vue 3 SPA via Inertia)"] -->|HTTPS :443| NginxHost["nginx host — TLS (Let's Encrypt)<br/>webaxon.dev, redirect 80→443"]
    NginxHost -->|proxy_pass| Web["container web (nginx)<br/>127.0.0.1:8000"]
    Web --> Php["container php (Laravel 12)"]
    Php -->|Eloquent| MySQL["container mysql<br/>127.0.0.1:3307"]
    Php --> Cache["cache store<br/>(file/database, Redis opsional)"]
    Node["container node<br/>(build aset sekali, lalu stop)"] --> Web
```

Komponen penting:
- **Frontend**: Vue 3 SPA dengan Inertia.
- **Backend**: Laravel 12; routes halaman → controller yang mengembalikan properti Inertia.
- **Data**: MySQL `classicmodels`; query agregat lewat Service (bukan langsung di controller).
- **Caching**: cache driver Laravel (file/database — lihat `.env`); Redis opsional.
- **Auth**: scope user tunggal (tanpa RBAC enforcement untuk saat ini — lihat DATA_PIPELINE §8.1).

## 2. Komponen & Tanggung Jawab

| Komponen | Tanggung Jawab | Controller |
|----------|----------------|------------|
| Dashboard utama | KPI + tren ringkasan seluruh penjualan | `DashboardController` |
| Product | Tabel & chart produk | `ProductController` |
| ProductLine | Agregat per lini produk | `ProductLineController` |
| Customer | Tabel & detail customer | `CustomerController` |
| Order Trends | Tren order & revenue bulanan | `OrderTrendsController` |
| Order Detail | Detail tiap order | `OrderDetailsController` |
| Payment | Ringkasan pembayaran | `PaymentController` |
| SalesRep | Performa sales rep | `SalesRepController` |
| Vendor | Agregat per vendor produk | `VendorController` |
| Fulfillment | Status pemenuhan order | `FulfillmentController` |
| Inventory | Stok produk | `InventoryController` |
| Query Service | Agregat (revenue, order count, top-N, dst) dgn eager loading & pagination | `app/Services/QueryService.php` |
| MySQL | Dataset `classicmodels`, index untuk query agregat | PB-02, PB-03 |
| Cache store | Cache agregat & session store | PB-07 |

## 3. Data Flow per Alur Utama

### 3.1 Akses Halaman (Overview)
```
1. Browser meminta GET /overview (sudah login)
2. Middleware auth → izin
3. Controller memanggil QueryService::overviewKpis($filters)
4. Service: cek cache → bila ada return; bila tidak → query agregat MySQL
5. Data masuk cache (TTL 5 menit)
6. Controller return Inertia::render('Overview', $props)
7. Vue render KPI cards + line chart tren bulanan
```

### 3.2 Filter Global (shareable URL)
```
1. FE mengubah filter (tanggal/negara/productLine/vendor)
2. Inertia navigasi ke URL baru: /overview?from=..&country=..&productLine=..
3. Controller validasi whitelist param (SEC-14)
4. Query Service jalankan ulang & cache per-kombinasi-filter (cache key = params hash)
5. Vue render hasil; URL tetap bisa di-share/refresh
```

### 3.3 Detail Drill-down
```
1. Klik baris/kartu (mis. customer) → Inertia Link ke /customers/123
2. Middleware auth; tampilkan hanya data milik user (IDOR check)
3. Controller serve detail orders + produk ke customer itu
4. Breadcrumb/back menjaga alur navigasi
```

## 4. Environment & Deployment Topology

| Environment | Tujuan | Deploy | Data |
|-------------|--------|--------|------|
| `dev` | lokal dev | `php artisan serve` + Vite dev / `make deploy-dev` | MySQL di container (seeded classicmodels) |
| `production (VM Azure)` | server `vm-axon-dev` | Docker Compose: `web` (nginx), `php`, `mysql`, `queue`, `node` (isolasi network `frontend`/`backend`); nginx host 443 sebagai reverse proxy; CI/CD DevSecOps via GitHub Actions | MySQL container, dataset classicmodels |

Topologi aktual server:
```
Internet ──► nginx host :443 (TLS, Let's Encrypt, webaxon.dev)
                 │  proxy_pass
                 ▼
        container web :80   (bind 127.0.0.1:8000 di host)
                 │
        container php (FPM) + queue worker
                 │
        container mysql :3306  (bind 127.0.0.1:3307 di host)
```
- Port DB (`3307`) & app (`8000`) hanya listen di `127.0.0.1` — publik hanya via nginx 443 (SEC-26).
- SSH admin dilindungi: key-only ed25519, fail2ban, UFW LIMIT, root off.
- Backup DB harian (cron 02:00) dengan retensi 7 hari.
- Orkestrasi = docker-compose (SEC-27).

## 5. Konvensi Data & Integrasi

- Nama database tetap `classicmodels`, terkunci oleh `USE classicmodels` di dalam
  dump. **Tabel dataset dibuat oleh import dump, bukan oleh migration.**
  Migration hanya menangani tabel aplikasi (`users`, `cache`, `sessions`, dst) dan
  menormalkan charset/trim. Alasan & konsekuensinya di
  `docs/DATA_PIPELINE.md` §4.1.
- Normalisasi anomali data dilakukan `App\Services\DataCleaner`, dipanggil dari
  migration maupun `php artisan data:quality --fix` — idempoten dan bukan
  seeder. Yang dinormalkan: spasi tepi pada 7 kolom (52 baris, terbesar
  `customers.contactFirstName`). Dump asli tidak pernah diubah.
- Numerik currency `DECIMAL`; agregat dikonversi `float` hanya di presentation layer.
- Tidak ada integrasi eksternal (SSO, ERP, payment gateway) — out of scope PRD.
- **Tidak ada modul export/import** di aplikasi ini — MVP hanya visualisasi
  (tabel, chart, KPI).

## 6. Non-Functional Constraints (dari PRD/NFR)

| Aspek | Keputusan arsitektur |
|-------|----------------------|
| Performa P95 < 2s | Cache agregat + index + eager loading; lazy load chart berat |
| Keamanan | Semua di SECURITY.md; enforce di backend |
| Skalabilitas | App stateless (session di Redis/Cache) → mudah horizontal scale |
| Maintainability | Query Service sentral; eslint/phpstan; dokumentasi per service |
| Usability | Responsive FE + state loading/empty/error di tiap modul |

## 7. AVOID / Keputusan yang Ditolak

| Keputusan ditolak | Alasan |
|-------------------|--------|
| REST API JSON publik terpisah + FE fetch manual | Duplikasi auth/logic; pakai Inertia (server-driven) |
| Query tersebar di controller | Sulit test & cache; centralkan di Query Service |
| Crawl raw SQL besar di controller | Risiko SQL injection & N+1; wajib Eloquent + review (SEC-11) |
| Meletakkan DB di container public | Risiko eksposure (SEC-26) |
| Modul export/import file | Out of scope MVP — dashboard hanya visualisasi |
