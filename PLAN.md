# Axon Sales Report — DevSecOps Dashboard

Sistem Dashboard Pelaporan Penjualan (Axon Sales Report) yang dibangun dengan stack Laravel, Inertia.js, dan Vue.js. Proyek ini mengimplementasikan kerangka kerja DevSecOps secara end-to-end berbasis panduan NIST SSDF dan OWASP DevSecOps Guideline.

---

## 👥 Pembagian Peran & Tanggung Jawab Tim

### 1. Backend Developer
* Mengembangkan API dan logika bisnis pada Laravel (Controller, Service, Repository, Model).
* Menerapkan *secure coding* pada backend: sanitasi input, validasi data, proteksi SQL Injection, RBAC authorization, dan penanganan autentikasi (JWT/Session).
* Menyusun database schema, migration, dan seeders.
* Bertanggung jawab melakukan *remediation* jika pemindaian SAST/SCA menemukan celah keamanan pada level backend.

### 2. Frontend Developer
* Mengembangkan antarmuka pengguna dengan Vue.js dan mengintegrasikannya melalui Inertia.js.
* Menerapkan *secure coding* pada frontend: sanitasi output, proteksi XSS/CSRF, dan validasi input client-side.
* Mengelola state management, routing, dan komponen UI.
* Bertanggung jawab melakukan *remediation* jika pemindaian SAST/SCA menemukan celah keamanan pada level frontend (NPM packages).

### 3. DevOps & Infrastructure
* Menyiapkan `Dockerfile` (multi-stage build, non-root user) dan `docker-compose.yml` untuk lingkungan dev & staging.
* Menyusun alur kerja CI/CD (GitHub Actions / GitLab CI) untuk otomatisasi build, pengujian, dan deployment.
* Pengaturan *observability* (logging, metrics), hardening server production, serta integrasi pemindaian runtime (DAST).
* Mengintegrasikan alat pemindaian keamanan (Secret Scan, SAST, SCA, Image Scan) ke dalam CI/CD pipeline.

### 4. DevSecOps Lead & Governance
* Menyusun *Threat Statement* dan pemetaan risiko bisnis pada awal proyek.
* Menentukan ambang batas lulus/gagal pipeline (*Security Gate Policy*).
* Mengelola pengecualian (*waiver*), serta memastikan ketersediaan *evidence* (SBOM, SARIF, DAST Reports).
* Mengkoordinasikan audit keamanan dan memastikan compliance terhadap NIST SSDF.

---

## 🏗️ Stack Teknologi

- **Backend:** Laravel (PHP)
- **Frontend:** Vue.js
- **Bridge (Monolith):** Inertia.js
- **Database:** MySQL
- **Containerization:** Docker & Docker Compose
- **DevSecOps Tooling:**
  - *Secret Scanning:* Gitleaks / Detect-Secrets
  - *SAST:* Semgrep / SonarQube / PHPStan
  - *SCA & SBOM:* Trivy / Syft / Composer & NPM Audit
  - *Container Scanning:* Trivy / Grype
  - *DAST:* OWASP ZAP (Pasif)

---

## 🛡️ Threat Statement & Manajemen Risiko

### Threat Statement

- **Aset Utama:** Data Transaksi Penjualan, Kredensial Database, Token Autentikasi User, & Source Code Aplikasi.
- **Aktor Ancaman:** Penyerang eksternal, pengguna internal tidak berwenang (privilege escalation), dan insiden kebocoran kredensial tidak sengaja di repositori.
- **Jalur Serangan:** *Hardcoded secrets* pada VCS, ketergantungan dependensi bermasalah (NPM/Composer packages), salah konfigurasi container, serta celah OWASP Top 10 (XSS, Broken Access Control, Injection).
- **Dampak Risiko:** Kebocoran laporan keuangan sensitif, kompromi akun administrator, dan potensi pembajakan runner CI/CD.

### Manajemen Risiko

| Risiko | Probabilitas | Dampak | Mitigasi |
|---|---|---|---|
| Hardcoded secrets bocor di VCS | Tinggi | Kritis | Gitleaks pada pre-commit & CI, rotasi kredensial rutin |
| Dependensi bermasalah (NPM/Composer) | Sedang | Tinggi | SCA scanning (Trivy/Composer Audit), pinning versi, Renovate/Dependabot |
| Celah OWASP Top 10 (XSS, Injection) | Sedang | Kritis | SAST (Semgrep), RBAC, validasi input di backend & frontend |
| Container image tidak aman | Sedang | Tinggi | Container scanning (Trivy/Grype), base image official, non-root user |
| Kompromi akun administrator | Rendah | Kritis | MFA, RBAC ketat, audit log, rotasi session/token |
| Pembajakan runner CI/CD | Rendah | Sedang | Hardening runner, pin action versi, izin minimum (*least privilege*) |
