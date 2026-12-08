# KEAMANAN — Axon Sales Dashboard

Versi: 2.0 (2026-10-06)
Referensi: OWASP Top 10 (2021), PRD, THREAT_MODEL.md
Detail perubahan infrastruktur terbaru: `SECURITY-FIXES.md`

## 1. Prinsip

- **Shift Left**: keamanan di tiap fase (Plan → Code → Build → Test → Deploy → Operate).
- **Least Privilege**: user & service hanya dapat akses minimum.
- **Defense in Depth**: kontrol berlapis (validasi + auth + audit + monitoring).
- **Secret tidak pernah masuk repo.**

## 2. Requirements Keamanan

### 2.1 Autentikasi & Sesi
| ID | Requirement | Status |
|----|-------------|--------|
| SEC-01 | Login via Laravel (Breeze), password ter-hash (bcrypt/argon) | ✅ Implemented |
| SEC-02 | Rate-limit login (5x gagal → lockout) | ✅ Implemented |
| SEC-03 | Sesi: HTTPS only, regenerate session id saat login, expire idle | ✅ Implemented |
| SEC-04 | Logout invalidasi session server-side | ✅ Implemented |
| SEC-05 | Token tidak disimpan di localStorage (default httpOnly cookie) | ✅ Implemented |

### 2.2 Input & Data
| ID | Requirement | Status |
|----|-------------|--------|
| SEC-11 | Semua query via Eloquent/prepared statement; hindari raw `DB::raw()` | ✅ Implemented |
| SEC-12 | Escape output otomatis (Vue auto-escape); hindari `v-html` | ✅ Implemented |
| SEC-13 | Validasi input Laravel untuk semua request (tipe, length, enum, tanggal) | ✅ Implemented |
| SEC-14 | Batasi ukuran & filter param (pagination max, whitelist filter) | ✅ Implemented |

### 2.3 Aplikasi & Dependensi
| ID | Requirement | Status |
|----|-------------|--------|
| SEC-15 | `composer audit` & `npm audit` di CI (`dependency-scan`) + Dependabot | ✅ Aktif (non-blocking audit) |
| SEC-16 | SAST di pipeline (`sast-scan` via Semgrep + artifact SARIF) | ✅ Aktif (non-blocking sementara) |
| SEC-17 | Update framework & dependency rutin | ✅ Dependabot aktif (`.github/dependabot.yml`) |
| SEC-18 | Security header: `X-Content-Type-Options`, `X-Frame-Options` sudah aktif; `Content-Security-Policy` & HSTS masih rencana | ⬜ Sebagian |
| SEC-19 | CSRF protection aktif (Laravel default) | ✅ Implemented |

### 2.4 Data & Privasi
| ID | Requirement | Status |
|----|-------------|--------|
| SEC-20 | Klasifikasi data: internal / confidential / public | ✅ Implemented (§4.2) |
| SEC-21 | Audit log: siapa melakukan apa + timestamp | ✅ Implemented |
| SEC-22 | Retensi: log audit ≥ 1 tahun, backup ≥ 7 hari | ✅ Implemented (backup 7 hari) |
| SEC-23 | Backup dienkripsi/aman di storage | ✅ Backup harian otomatis (§2.6) |

### 2.5 Transport & Infrastruktur
| ID | Requirement | Status |
|----|-------------|--------|
| SEC-24 | HTTPS wajib (TLS 1.2+), redirect HTTP→HTTPS | ✅ Implemented (§3) |
| SEC-25 | `.env`/secret tidak di repo + Gitleaks secret scan di CI (`secret-scan`) | ✅ Implemented |
| SEC-26 | Web & DB tidak terekspos publik; isolasi network `frontend`/`backend` di Compose | ✅ Implemented (`127.0.0.1` + network) |
| SEC-27 | Container run as non-root (`www-data` / `1000:1000`) + Hadolint di CI | ✅ Implemented |
| SEC-28 | Image scan (Trivy) + SBOM CycloneDX di CI (`container-scan`) | ✅ Aktif (report + artifact) |

### 2.6 Operasional
| ID | Requirement | Status |
|----|-------------|--------|
| SEC-29 | Monitoring & alert anomali login | ⬜ Rencana |
| SEC-30 | Backup terverifikasi (test-restore berkala) | ⬜ Rencana |
| SEC-31 | Incident response plan sederhana | ⬜ Rencana |

## 3. Keamanan HTTPS (SEC-24)

| Kontrol | Detail | Status |
|---------|--------|--------|
| Sertifikat | Let's Encrypt via Certbot, domain `webaxon.dev` | ✅ |
| Redirect | HTTP port 80 → 301 ke HTTPS | ✅ |
| TLS | 1.2+ (konfigurasi Certbot/nginx) | ✅ |
| Public entry | Hanya port 443 (nginx host); app container bind `127.0.0.1:8000` | ✅ |
| Database | Bind `127.0.0.1:3307`, tidak terekspos publik | ✅ |
| Auto-renew | Certbot systemd timer (renewal check 2x/hari); sertifikat berlaku 90 hari, auto-renew sebelum <30 hari tersisa | ✅ |
| Monitoring expiry | Cek berkala `certbot certificates` / alert sebelum expired | ⬜ Rencana |
| HSTS | Header `Strict-Transport-Security` | ⬜ Rencana |
| HTTP→HTTPS untuk API/asset | Semua via reverse proxy, tidak ada port app langsung | ✅ |

Verifikasi: `curl -I https://webaxon.dev` mengembalikan `200` + redirect dari `http://`.

## 4. Kebijakan

### 4.1 Password
- Minimal 8 (disarankan 12+), reset bila suspect breach, no sharing, rate-limit per akun & IP.

### 4.2 Retensi & Klasifikasi
| Klasifikasi | Contoh | Retensi |
|-------------|--------|---------|
| Internal | Data penjualan (demo classicmodels) | Selama project aktif |
| Confidential | Kredensial, audit log, backup | Log ≥ 1 tahun; backup ≥ 7 hari |
| Public | Dokumentasi | Tanpa batas |

### 4.3 Secret Handling
- Tidak ada secret di repo/commit history/gambar.
- Revoke & rotate secret yang pernah bocor.
- Key privat SSH hanya di perangkat admin & GitHub Secrets.

### 4.4 Dependensi & Update
- Patch: segera. Minor: kuartalan. Major: dengan test.
- `apt update && apt upgrade` berkala; `docker compose pull` untuk image.

## 5. Verifikasi

| Gate | Kapan | Kontrol dicek |
|------|-------|----------------|
| Code review | Tiap PR | SEC-11, SEC-12, SEC-13, SEC-19 |
| CI pipeline | Tiap push/PR (`development`) | Gitleaks, `composer`/`npm` audit, Semgrep, Hadolint, Trivy + SBOM, PHPUnit |
| Security test manual | Sebelum rilis | SEC-02, SEC-12 |
| UAT | Sebelum launch | SEC-01, SEC-21, SEC-22 |
| Backup restore test | Berkala | SEC-23, SEC-30 |

## 6. Out of Scope

- PCI/fintech compliance.
- Multi-tenancy & GDPR lengkap.
- Pentest eksternal komersial.
