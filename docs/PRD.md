# PRD — Axon Sales Dashboard

| Field | Nilai |
|-------|-------|
| Nama Produk | Axon Sales Dashboard |
| Versi | 2.0 (2026-10-06) |
| Tanggal | 2026-09-21 |
| Pemilik Dokumen | PM |
| Status | Draft  |

## 1. Latar Belakang & Tujuan

Axon adalah retailer mobil klasik (classic cars). Saat ini data penjualan (database MySQL `classicmodels`)
tersebar dan belum punya sistem terpusat untuk analisis, sehingga pengambilan keputusan lambat dan tidak akurat.

**Tujuan**: membangun aplikasi web dashboard BI (Business Intelligence) yang terpusat, interaktif, dan
mendekati real-time, menggantikan dashboard PowerBI statis, agar tim sales & manajemen bisa mengambil
keputusan berbasis data.

## 2. Problem Statement

- Data penjualan tidak terpusat & tidak terorganisir → akurasi rendah.
- Tidak ada tools analisis → tim sales sulit memahami tren pasar.
- Manajemen tidak mendapat laporan penjualan yang tepat waktu.
- Insight yang ada hanya statis (satu dashboard gambar), tidak bisa di-filter per negara/tanggal/produk.

## 3. Stakeholder

| Stakeholder | Kepentingan |
|-------------|-------------|
| Manajemen / Direksi | Laporan performa, keputusan strategis |
| Tim Sales | Data customer & prospek, performa sales rep |
| Purchasing / Inventory | Data vendor, stok, produk tidak laku |
| Tim IT/DevOps | Operasional, keamanan, deploy |
| QA | Kualitas & acceptance |

## 4. Scope

### Dalam Scope (MVP)
- Login & manajemen akses (scope user tunggal — tanpa RBAC untuk saat ini)
- Halaman Overview: KPI total revenue, total orders, total customer, avg order value + tren
- Modul analitik: Product, Product Line, Customer, Order Trends, Payment, Sales Rep, Vendor,
  Order Fulfillment, Inventory/Unsold
  - **Batasan Vendor**: dump tidak punya tabel `vendors`. Modul ini hanya bisa
   kersorten dari `products.productVendor` (jumlah produk, kuantitas, revenue).
    Data kontak vendor tidak tersedia. Lihat `docs/DATA_PIPELINE.md` §6.2.
  - **Order Fulfillment & Inventory/Unsold** tidak punya baseline di file soal,
    jadi angka keduanya wajib diturunkan dari dataset bersih.
- Filter global (tanggal, negara, product line, vendor) & drill-down
- Responsif (desktop & mobile)

Dashboard bersifat **read-only**: menampilkan tabel, chart, dan KPI — tanpa modul
export atau import file.

### Luar Scope (fase berikutnya)
- Integrasi data eksternal / realtime API penjualan live
- Prediksi/machine learning forecasting
- Mobile native app
- Integrasi ERP/CRM third-party

## 5. User Stories Ringkas

| Sebagai | Saya ingin | Sehingga |
|---------|-----------|----------|
| Manajemen | melihat KPI & tren penjualan tahunan | keputusan strategis berbasis data |
| Sales Manager | melihat performa per sales rep & office | evaluasi & reward kinerja |
| Sales Rep | melihat customer & top produk | strategi penjualan & retention |
| Purchasing | melihat analisis vendor & produk tidak laku | optimalisasi supply chain |
| Admin | login & melihat data dashboard | akses data terkontrol |

Backlog lengkap (dengan acceptance criteria per item) dikelola di GitHub Issues — lihat Backlog (E1–E8).

## 6. KPI Produk & Success Metric

| KPI | Target |
|-----|--------|
| Adopsi pengguna (aktif/minggu) | ≥ 80% dari target user internal |
| Waktu memuat halaman Overview | P95 < 2 detik |
| Akurasi angka vs query SQL baseline | 100% (validasi silang) |
| Response code error rate | < 1% |
| Uptime | ≥ 99.5% |
| Skor audit Lighthouse | ≥ 90 |
| Coverage unit/feature test | ≥ 70% |

## 7. Non-Functional Requirements (NFR)

| Aspek | Kebutuhan |
|-------|-----------|
| Performa | P95 < 2s; cache query agregat; load test 100 user konkuren |
| Keamanan | HTTPS, input validation, rate-limit login, OWASP Top 10 baseline, secret di env (bukan kode), audit log, hardening server (fail2ban, UFW, SSH key-only) |
| Ketersediaan | Uptime ≥ 99.5%; backup DB harian terverifikasi |
| Skalabilitas | Horizontal scaling via load balancer bila perlu; query berbasis index |
| Usability | Responsif mobile 375px & desktop 1440px; aksesibilitas WCAG level AA |
| Maintainability | Struktur modular (Epic E1–E8), dokumentasi teknis & runbook |
| Kompatibilitas | Chrome, Edge, Firefox versi terakhir |

## 8. Tech Stack

| Layer | Teknologi |
|-------|-----------|
| Backend | Laravel 12 (PHP) |
| Frontend | Vue 3 + Inertia.js |
| Build | Vite + TailwindCSS |
| Komponen UI | PrimeVue 4.5.5 (mode `unstyled` + Tailwind) |
| Chart | Chart.js 4.5.1 (via PrimeVue Chart) |
| Database | MySQL (`classicmodels` — 8 tabel) |
| Infra | Docker, CI/CD, staging + production (VM Azure + nginx + Let's Encrypt) |
| Testing | PHPUnit / Playwright/Cypress / Manual Test |

## 9. Definisi Role Tim

| Role | Tanggung Jawab |
|------|----------------|
| PM | Backlog & prioritas (GitHub), milestone, komunikasi tim, acceptance, dokumentasi plan |
| Fullstack Developer | Migration/seeder, model, query agregat (BE Laravel), controller, Vue+Inertia (FE), chart, tabel/filter/drill-down, caching, Docker & CI/CD |
| DevOps | Deploy ke Azure VM via Docker Compose, CI/CD (GitHub Actions), monitoring, backup, server hardening & **security** (SSH, firewall, fail2ban, TLS) |
| QA | Test plan & UAT, unit/feature/E2E test, load & cross-browser, sign-off |

## 10. Deliverables Fase Plan 

- `docs/PRD.md`
- `docs/SECURITY.md`
- `docs/THREAT_MODEL.md`
- `docs/ARCHITECTURE.md`
- `docs/TEST_PLAN.md`
- `docs/RISK.md`
- Backlog & sprint → GitHub Issues/Milestones/Projects
- Pipeline & secret → config repo (`.github/workflows/*`, `.env.example`)

## 11. Asumsi & Risiko Tingkat Tinggi

- **Data**: dump `classicmodels` ber-`latin1` (nilai byte-nya utuh, yang rusak
  penampilannya). Anomali nyata: spasi berlebih di tepi **7 kolom** — 52 baris,
  terbesar `customers.contactFirstName` (44 dari 122 customer). Semuanya sudah
  dinormalkan oleh `App\Services\DataCleaner` lewat migration, bukan seeder.
  Rincian di `docs/DATA_PIPELINE.md` §3.1.
- **Keakuratan**: tiap angka modul divalidasi terhadap query baseline yang
  diturunkan dari **dataset `classicmodels` setelah dibersihkan**.
  `Axon SQL (1).sql` **bukan** acuan — file itu latihan berisi soal
  ("Write a query to find…") yang sebagian salah dan sebagian tidak bisa
  dijalankan via PDO. Alasannya di `docs/DATA_PIPELINE.md` §8.2–§8.3.
- **Auth adalah fitur baru** (tidak ada di data/file axon asli).
- **Risiko**: keterlambatan sprint, ketidaktersediaan environment, perubahan scope → detail di `docs/RISK.md`.
