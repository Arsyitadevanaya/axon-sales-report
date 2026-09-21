# PRD — Axon Sales Dashboard

| Field | Nilai |
|-------|-------|
| Nama Produk | Axon Sales Dashboard |
| Versi | 1.0 (draft) |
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
- Login & manajemen akses (RBAC: admin, analyst, viewer)
- Halaman Overview: KPI total revenue, total orders, total customer, avg order value + tren
- Modul analitik: Product, Product Line, Customer, Order Trends, Payment, Sales Rep, Vendor,
  Order Fulfillment, Inventory/Unsold
- Filter global (tanggal, negara, product line, vendor) & drill-down
- Export CSV/Excel (PDF + optional)
- Responsif (desktop & mobile)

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
| Admin | mengelola user & membatasi akses | kerahasiaan data terjaga |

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
| Keamanan | HTTPS, RBAC, input validation, rate-limit login, OWASP Top 10 baseline, secret di env (bukan kode), audit log |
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
| Chart | ApexCharts / ECharts |
| Database | MySQL (`classicmodels` — 8 tabel) |
| Infra | Docker, CI/CD, staging + production |
| Testing | PHPUnit / Playwright/Cypress / Manual Test |

## 9. Definisi Role Tim

| Role | Tanggung Jawab |
|------|----------------|
| PM | Backlog & prioritas (GitHub), milestone, komunikasi tim, acceptance, dokumentasi plan |
| BE (Laravel) | Migration/seeder, model, query agregat, auth & RBAC, controller/API, caching, export, Docker & CI/CD |
| FE (Vue+Inertia) | Komponen, layout & tema, chart, tabel/filter/drill-down, responsif & aksesibilitas |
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

- **Data**: dump `classicmodels` ber-`latin1`, ada anomali (mis. spasi ekstra di kolom country, `Norway  `) → perlu normalisasi saat seeder.
- **Keakuratan**: tiap angka modul divalidasi terhadap query baseline di `Axon SQL.sql`.
- **Auth adalah fitur baru** (tidak ada di data/file axon asli).
- **Risiko**: keterlambatan sprint, ketidaktersediaan environment, perubahan scope → detail di `docs/RISK.md`.
