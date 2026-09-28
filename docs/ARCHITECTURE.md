# ARCHITECTURE — Architecture & Data Flow (Axon Sales Dashboard)

| Field | Nilai |
|-------|-------|
| Versi | 1.0 (draft) |
| Status | Single source of truth teknis |
| Referensi | PRD (tech stack & NFR), SECURITY.md (SEC-xx), THREAT_MODEL.md (TM-xx)

## 1. Gambaran Arsitektur

Monolith modular Laravel (BE) + SPA Vue di-render via Inertia, disajikan dari server yang sama —
tanpa API gateway terpisah.
![alt text](<User Activity Management-2026-09-21-160837.png>)


Komponen penting:
- **Frontend**: Vue 3 SPA dengan Inertia.
- **Backend**: Laravel 11; routes halaman → controller yang mengembalikan properti Inertia.
- **Data**: MySQL `classicmodels`; query agregat lewat Service (bukan langsung di controller).
- **Caching**: hasil agregat di-cache (Redis default, fallback file) dengan TTL + invalidate.

## 2. Komponen & Tanggung Jawab

| Komponen | Tanggung Jawab | Cakupan PB |
|----------|----------------|------------|
| Vue Pages | Overview, Product, ProductLine, Customer, Order Trends, Payment, SalesRep, Vendor, Fulfillment, Inventory | PB-17..26 |
| Komponen UI | KPI card, tabel data (filter/sort/page), chart Line/Bar/Pie | PB-12..15, PB-27..29 |
| Inertia Layer | Fetch data per halaman (server-driven); link antar halaman; form & query param | PB-27, PB-28 |
| Controller | Auth & otorisasi request → delegasi ke Service → return Inertia/response | PB-06, PB-08..11 |
| Query Service | Agregat (revenue, order count, top-N, dst) dgn eager loading & pagination | PB-05, PB-07 |
| Export Service | CSV/Excel (stream/chunk), PDF snapshot | PB-30, PB-31 |
| MySQL | Dataset `classicmodels`, index untuk query agregat | PB-02, PB-03 |
| Redis/Cache | Cache agregat & session store | PB-07 |

## 3. Data Flow per Alur Utama

### 3.1 Akses Halaman (Overview)
```
1. Browser meminta GET /overview (sudah login)
2. Middleware auth + RBAC (role ≥ analyst) → izin
3. Controller memanggil QueryService::overviewKpis($filters)
4. Service: cek cache → bila ada return; bila tidak → query agregat MySQL
5. Data masuk cache (TTL 5 menit)
6. Controller return Inertia::render('Overview', $props)
7. Vue render KPI cards + line chart tren bulanan
8. Event user action → audit log (akses halaman)
```

### 3.2 Filter Global (shareable URL)
```
1. FE mengubah filter (tanggal/negara/productLine/vendor)
2. Inertia navigasi ke URL baru: /overview?from=..&country=..&productLine=..
3. Controller validasi whitelist param (SEC-14/15)
4. Query Service jalankan ulang & cache per-kombinasi-filter (cache key = params hash)
5. Vue render hasil; URL tetap bisa di-share/refresh
```

### 3.3 Export CSV (role analyst+)
```
1. User klik "Export CSV" — POST /export/csv dengan filter aktif
2. Middleware RBAC (analyst/admin) + tick audit log (export dibuat)
3. Export Service: query stream/chunk, sanitasi formula (SEC-13), response download
4. Response file CSV (BOM), nama file deskriptif + tanggal
```

### 3.4 Detail Drill-down
```
1. Klik baris/kartu (mis. customer) → Inertia Link ke /customers/123
2. Middleware auth; tampilkan hanya data yang diizinkan role (IDOR check, SEC-11)
3. Controller serve detail orders + featured produk kepada customer itu
4. Breadcrumb/back menjaga alur navigasi
```

## 4. Environment & Deployment Topology

| Environment | Tujuan | Deploy | Data |
|-------------|--------|--------|------|
| `dev` | lokal dev | `php artisan serve` + Vite dev | MySQL lokal (seeded classicmodels) |
| `staging` | CI, UAT, security test | CI/CD pipeline → staging env | copy anonim data produksi (jangan PII asli) |
| `prod` | produksi | promo dari main (tagg/release) | data produksi penuh, backup harian |

Topologi prod (sederhana, siap scaling):
```
[Load Balancer/TLS] → [Laravel app(s)] → [Redis] & [MySQL]
```
- App dan web server bisa satu proses (monolith) di 1–2 noda di awal.
- MySQL & Redis terpisah dari app, tidak terekspose publik (SEC-28).
- Docker: image app non-root (SEC-29), compose untuk dev; prod pakai orchestration minimal (docker-compose/Dokploy/K8s bila tim siap).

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
- Tidak ada integrasi eksternal (SSO, ERP, payment gateway) di MVP — out of scope PRD.

## 6. Non-Functional Constraints (dari PRD/NFR)

| Aspek | Keputusan arsitektur |
|-------|----------------------|
| Performa P95 < 2s | Cache agregat + index + eager loading; lazy load chart berat |
| Keamanan | Semua di SECURITY.md; enforce di backend (SEC-08), bukan FE |
| Skalabilitas | App stateless (session di Redis/Cache) → mudah horizontal scale |
| Maintainability | Query Service sentral; eslint/phpstan; dokumentasi per service |
| Usability | Responsive FE + state loading/empty/error di tiap modul |

## 7. AVOID / Keputusan yang Ditolak

| Keputusan ditolak | Alasan |
|-------------------|--------|
| REST API JSON publik terpisah + FE fetch manual | Duplikasi auth/logic; pakai Inertia (server-driven) |
| Query tersebar di controller | Sulit test & cache; centralkan di Query Service |
| Crawl raw SQL besar di controller | Risiko SQL injection & N+1; wajib Eloquent + review (SEC-12) |
| Meletakkan DB di container public | Risiko eksposure (SEC-28) |
