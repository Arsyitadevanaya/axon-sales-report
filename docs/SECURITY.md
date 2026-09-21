# SECURITY — Security Requirements (Axon Sales Dashboard)

| Field | Nilai |
|-------|-------|
| Versi | 1.0 (draft) |
| Status | Kontrak keamanan — statis, review berkala |
| Referensi | OWASP Top 10 (2021), PRD, THREAT_MODEL.md |

## 1. Prinsip Dasar

- **Shift Left**: keamanan dipertimbangkan di setiap fase dev (Plan → Code → Build → Test → Release → Deploy → Operate).
- **Least Privilege**: pengguna dan service hanya mendapat akses minimum yang dibutuhkan.
- **Defense in Depth**: kontrol berlapis (input validation + auth + audit + monitoring).
- **Zero Trust pada data**: validasi server-side untuk semua data (FE bisa dibypass).
- **Secret tidak pernah masuk kode/repo**.

## 2. Requirements Keamanan (fungsional & teknis)

### 2.1 Autentikasi & Sesi
| ID | Requirement |
|----|-------------|
| SEC-01 | Login via Laravel (Breeze) + password di-hash (bcrypt/argon). Tidak menyimpan password plaintext |
| SEC-02 | Rate-limit login (mis. 5x gagal → lockout 5 menit / backoff) |
| SEC-03 | Sesi: HTTPS only, regenerasi session id saat login, expire idle session (mis. 2 jam) |
| SEC-04 | Logout invalidasi session server-side (bukan hanya FE) |
| SEC-05 | Pemberitahuan/policy tidak menyimpan token di localStorage (*default: httpOnly cookie*) |

### 2.2 Otorisasi (RBAC)
| ID | Requirement |
|----|-------------|
| SEC-06 | Role: `admin`, `analyst`, `viewer` dengan matrix akses |
| SEC-07 | Enforce di **backend** (middleware/controller), bukan hanya sembunyikan menu FE |
| SEC-08 | Viewer: read-only, tanpa export. Analyst: + export. Admin: + manajemen user |
| SEC-09 | Default-deny: route baru otomatis butuh autentikasi kecuali terdaftar eksplisit (mis. login) |
| SEC-10 | IDOR check: akses detail (customer/product) diverifikasi kepemilikan/hak akses |

### 2.3 Input & Data
| ID | Requirement |
|----|-------------|
| SEC-11 | **SQL Injection**: semua query via Eloquent/prepared statements; larang raw `DB::raw()` sembarangan; review query agregat |
| SEC-12 | **XSS**: escape semua output (Vue auto-escape); hindari `v-html`; jika perlu sanitasi via library |
| SEC-13 | Validasi input: rules Laravel untuk semua request (tipe, length, enum, tanggal) |
| SEC-14 | Limitasi ukuran/filter param (pagination max, filter whitelist) untuk cegah abuse |

### 2.4 Aplikasi & Dependensi
| ID | Requirement |
|----|-------------|
| SEC-15 | **Dependency scan**: audit `composer audit` & `npm audit` di CI; blokir build bila critical |
| SEC-16 | **SAST**: phpstan/psalm + eslint pada pipeline lint |
| SEC-17 | Framework & dependency di-update rutin (sekaligus per kuartal) |
| SEC-18 | Header keamanan: `Content-Security-Policy`, `X-Content-Type-Options`, `X-Frame-Options`, `Strict-Transport-Security` |
| SEC-19 | CSRF protection aktif (Laravel default + double-check pada semua form/Inertia) |

### 2.5 Data & Privasi
| ID | Requirement |
|----|-------------|
| SEC-20 | **Privasi**: klasifikasi data — penjualan/internal (=internal), user credential (rahasia) |
| SEC-21 | Audit log: siapa (user) melakukan apa (akses halaman/export) + timestamp; log tidak bisa diedit user biasa |
| SEC-22 | Data retention: log audit ≥ 1 tahun; backup ≥ 30 hari; data lapangan sesuaikan kebijakan perusahaan |
| SEC-23 | Backup champion: hasil backup dienkripsi di storage (mis. SSE/encrypted bucket) |

### 2.6 Transport & Infrastruktur
| ID | Requirement |
|----|-------------|
| SEC-24 | HTTPS wajib (TLS 1.2+) di semua env non-local; redirect HTTP→HTTPS |
| SEC-25 | Secret: `.env`/Vault, tidak pernah di repo; `.env.example` tanpa nilai nyata; file `.env` di .gitignore |
| SEC-26 | Web server & DB tidak expose via publik; DB hanya akses dari app via network internal |
| SEC-27 | Container: run as non-root, minimal package, image distroless bila memungkinkan |
| SEC-28 | Docker image scan (mis. trivy) di CI sebelum rebuild produksi |

### 2.7 Operasional
| ID | Requirement |
|----|-------------|
| SEC-29 | Monitoring: error tracking, alert anomali login (brute-force detection) |
| SEC-30 | Backup terverifikasi (test-restore berkala, cf. PB-41) |
| SEC-31 | Incident response plano: kontak, eskalasi, komunikasi, dokumentasi pasca-insiden |
| SEC-32 | Uptime & SLA di PRD (≥99.5%) — security include availability |

## 3. OWASP Top 10 (2021) — Baseline Checklist

| Kategori OWASP | Status di Project | Kontrol |
|----------------|-------------------|---------|
| A01 Broken Access Control | Wajib | RBAC backend, default-deny, IDOR check |
| A02 Cryptographic Failures | Wajib | HTTPS/TLS, hash password, backup terenkripsi |
| A03 Injection | Wajib | Eloquent/prepared, validasi input, review raw query |
| A04 Insecure Design | Wajib | Threat modeling, limit param, audit log |
| A05 Security Misconfiguration | Wajib | Header keamanan, non-root container, env hardening |
| A06 Vulnerable Components | Wajib | composer/npm audit + update rutin |
| A07 Auth Failures | Wajib | Rate-limit, session hardening, password policy |
| A08 Data Integrity Failures | Review | CI lint/test, source control track, backup verify |
| A09 Logging Failures | Wajib | Audit log, monitoring, alert |
| A10 SSRF | Review | Tidak ada fetch URL eksternal; bila ada, whitelist & validasi |

## 4. Kebijakan Standar

### 4.1 Password Policy (fitur PB-11)
- Panjang minimal 8; disarankan 12+.
- Tidak wajib rotasi berkala (policy modern), tapi wajib reset bila suspect breach.
- Gunakan password manager; larang berbagi kredensial.
- Rate-limit per akun & per IP pada login.

### 4.2 Data Retention & Klasifikasi

| Klasifikasi | Contoh | Retention |
|-------------|--------|-----------|
| Internal | Data penjualan, customer, orders | Selama project/lisensi aktif |
| Confidential | Kredensial, audit log, backup | Log audit ≥1 tahun; backup ≥30 hari |
| Public | Dokumentasi ringkas | Tanpa batas (review berkala) |

### 4.3 Aturan Secret Handling
- Tidak ada secret di repo, commit history, gambar/docs.
- Revoke & rotate secret yang pernah bocor.
- `.env` tidak di-commit; gunakan Vault/CI secret untuk produksi.
- Konvensi nama variabel konsisten via `.env.example`.

### 4.4 Dependensi & Update
- Audit dependensi di setiap merge (CI).
- Update patch: segera; minor: kuartalan; major: direncanakan dengan test.
- Susbcribering ke security advisory (GitHub Dependabot).

## 5. Acceptance & Kapan Diverifikasi

| Gate | Kapan | Kontrol diverifikasi |
|------|-------|----------------------|
| Code review | Setiap PR | SEC-11 (query), SEC-12 (output), SEC-13 (validasi), SEC-19 (CSRF) |
| CI pipeline | Setiap push/PR | SEC-15 (audit), SEC-16 (SAST), SEC-28 (image scan) |
| Security test manual | Sebelum rilis (F4) | SEC-02 brute force, SEC-10 IDOR, SEC-12 XSS, SEC-31 eskalasi |
| UAT | Sebelum launch | SEC-08 matrix role, SEC-21 audit log, SEC-22 retention |
| Penetration check ringan | Kuartalan sejak produksi | OWASP checklist & alert review |

Definisi "aman untuk launch": semua SEC-01..32 ter-verify di env staging + hasil ditandatangani QA/PM.

## 6. Out of Scope (fase ini)
- PCI/fintech compliance (tidak ada payment processing nyata).
- Multi-tenancy & GDPR lengkap (data sementara demo classicmodels).
- Pentest eksternal komersial (opsional di kuartal 2).