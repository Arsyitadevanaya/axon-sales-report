# THREAT_MODEL — Threat Modeling (STRIDE)

| Field | Nilai |
|-------|-------|
| Versi | 1.0 (draft) |
| Metode | STRIDE (Spoofing, Tampering, Repudiation, Information Disclosure, DoS, Escalation) |
| Referensi | PRD, SECURITY.md (kontrol SEC-xx), ARCHITECTURE.md |
| Sifat | **Dinamis** — update tiap ada modul/fitur baru |

## 1. Aset & Batasan

| Aset | Klasifikasi | Dimana |
|------|-------------|--------|
| Data penjualan/orders (classicmodels) | Internal | MySQL |
| Data customer & payment | Internal | MySQL |
| Kredensial user | Confidential | DB (`users`) |
| Audit log | Confidential | DB |
| Konfigurasi/secret (.env/Vault) | Confidential | Server/CI |
| Kode & pipeline | Internal | GitHub |

Trust boundary utama: **Browser (FE) ↔ Server (Laravel)** dan **Server ↔ MySQL**.

## 2. Arsitektur Sistem
![Diagram Arsitektur dan User Activity](<User Activity Management-2026-09-21-160837.png>)

Titik risiko utama: login flow, parameter filter Inertia, endpoint export, query agregat, cache layer.

## 3. Threat List (STRIDE) — per Area

Format penilaian risiko:
**Likelihood (L)** 1–3 · **Impact (I)** 1–3 · **Risk = L×I** (Low 1–2, Medium 3–4, High 6–9).

### 3.1 Web App / Login

| ID | STRIDE | Threat | L | I | Risiko | Mitigasi (control SEC) |
|----|--------|--------|---|---|--------|-------------------------|
| TM-01 | S | Brute force login | 3 | 2 | 6 M | Rate-limit & lockout (SEC-02), monitor anomali (SEC-31) |
| TM-02 | S | Session hijacking (cookie) | 2 | 2 | 4 M | httpOnly+Secure cookie, SSL/TLS, regenerasi session (SEC-03, SEC-06) |
| TM-03 | S | Password default/dll (bocor lewat GitHub) | 2 | 3 | 6 M | Secret policy (SEC-27), `.env` di .gitignore, rotate bila bocor (SEC-42*) |
| TM-04 | I | SQL injection di query agregat/filter | 2 | 3 | 6 M | Eloquent/prepared; review raw query (SEC-12); input validation (SEC-14) |
| TM-05 | X | Stored XSS via render data produk/customer | 2 | 3 | 6 M | Vue auto-escape, larang `v-html` sembarangan (SEC-13) |
| TM-06 | X | CSRF pada form/export | 2 | 2 | 4 M | Laravel CSRF + double-check (SEC-21) |
| TM-07 | R | User menyangkal akses/export data sensitif | 2 | 2 | 4 M | Audit log tak bisa diedit user (SEC-23) |
| TM-08 | D | DoS via pencarian tanpa batas (PB-29) | 3 | 2 | 6 M | Max result, debounce, rate-limit (SEC-15, SEC-31) |
| TM-09 | D | DoS via pagination tak terbatas / filter berat | 2 | 2 | 4 M | Pagination max + index ke query (SEC-15) |
| TM-10 | E | User 'viewer' akses endpoint admin bidirek | 3 | 3 | 9 H | RBAC enforce backend (SEC-08), default-deny (SEC-10) |
| TM-11 | E | Priviledge escalation via role tampering di request | 2 | 3 | 6 M | Role dari server (session), bukan kiriman client (SEC-08, SEC-09) |

### 3.2 Backend / Query & Data

| ID | STRIDE | Threat | L | I | Risiko | Mitigasi |
|----|--------|--------|---|---|--------|----------|
| TM-12 | I | Blind SQL via filter/order param | 2 | 3 | 6 M | Whitelist kolom filter/sort (SEC-14, SEC-15) |
| TM-13 | R | Repudiasi query/data modif | 1 | 2 | 2 L | Audit & versioning skema; akun DB terpisah (SEC-23) |
| TM-14 | D | Query agregat lambat → resource exhaustion | 2 | 2 | 4 M | Index DB, cache (PB-07), load test threshold (PB-35) |
| TM-15 | D | Cache poisoning (data usang/rusak di Redis) | 1 | 2 | 2 L | TTL + invalidate; validasi data cache (SEC-15, PB-07) |
| TM-16 | S | Koneksi DB pakai kredensial bocor di config | 2 | 3 | 6 M | Secret Vault/env (SEC-27), DB tidak expose publik (SEC-28) |

### 3.3 Export / Reporting

| ID | STRIDE | Threat | L | I | Risiko | Mitigasi |
|----|--------|--------|---|---|--------|----------|
| TM-17 | I | Exposed sensitive data via export gratis | 2 | 3 | 6 M | Export hanya analyst+ (SEC-09); audit log export (SEC-23) |
| TM-18 | X | CSV/Excel injection (formula injection) | 1 | 3 | 3 M | Sanitasi sel diawali `= + - @` (BDD di SEC-13) |
| TM-19 | D | Export besar menyebabkan high memory/timeout | 2 | 2 | 4 M | Stream/chunk, batas row (PB-30, SEC-15) |
| TM-20 | S | URL export dapat diprediksi (predictable token) | 2 | 2 | 4 M | Export via POST/otorisasi; token acak sekali pakai bila async |

### 3.4 Deployment / Infra

| ID | STRIDE | Threat | L | I | Risiko | Mitigasi |
|----|--------|--------|---|---|--------|----------|
| TM-21 | S | Image Docker mengandung secret / CVE | 2 | 3 | 6 M | Trivy image scan + SBOM & Hadolint di CI, non-root (`www-data`), `.dockerignore` |
| TM-22 | S | Compromised dependency (supply chain) | 2 | 3 | 6 M | `composer audit` & `npm audit` di CI + lockfile (`composer.lock`, `package-lock.json`) |
| TM-23 | I | Secret tercatat di commit history (mis. `.env`) | 2 | 3 | 6 M | `.gitignore` + Gitleaks secret scan di CI (`fetch-depth: 0`) + rotation policy |
| TM-24 | I | Info disclosure via error message verbose | 2 | 2 | 4 M | Error page produksi tanpa stack trace (SEC-20/ops) |
| TM-25 | D | Service down karena kapasitas/DB | 1 | 3 | 3 M | Monitoring, backup, runbook (SEC-33, PB-41) |
| TM-26 | E | Menyalahgunakan CI untuk inject kode (PR monkey) | 1 | 3 | 3 M | Branch protection + required review (PB-wall → GIT_FLOW) |

## 4. Risk Register Ringkas

| Prioritas | Count | Tindakan | Deadline penanganan |
|-----------|-------|----------|---------------------|
| High | 1 (TM-10) | Fix dulu sebelum rilis: RBAC enforce backend + default-deny; test bobot di F3 | Sebelum F4 |
| Medium | 14 | Masuk acceptance criteria sprint terkait; wajib verify di code review & security test manual | Berjalan per fase |
| Low | 4 | Dicatat; dipantau; diperbaiki bila murah | Kuartalan |

## 5. yang Kritis Diprioritaskan (TL;DR)

1. **TM-10** — viewer naik hak akses → wajib fix sebelum launch.
2. **TM-01/TM-08/TM-12** — login brute-force, pencarian/filter overload, SQL injection → intercept oleh SEC-02/SEC-15/SEC-12 di CI & review.
3. **TM-17** — export = saluran kebocoran data → dibatasi role + audit.
