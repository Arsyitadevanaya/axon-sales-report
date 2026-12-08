# RISK — Risk Register & Respon Plan (Axon Sales Dashboard)

| Field | Nilai |
|-------|-------|
| Versi | 2.0 (2026-10-06) |
| Owner | PM |
| Referensi | PRD (asumsi & risiko), THREAT_MODEL.md (threat keamanan) |
| Sifat | Dinamis — dikelola terpisah, di-review tiap fase/kuartal |

## 1. Cara Membaca

- **Probabilitas (P)** 1–5 · **Dampak (D)** 1–5 · **Skor = P × D** (1–25)
- Banding skor: 1–4 Low · 5–9 Medium · 10–15 High · 16–25 Critical
- **Strategi**: Avoid / Mitigate / Transfer / Accept
- Tanggap darurat (`Owner + Tindakan`) di kolom respon & saat memicu

## 2. Risk Register

| ID | Kategori | Risiko | P | D | Skor | Level | Strategi | Mitigasi & Respon |
|----|----------|--------|---|---|------|-------|----------|-------------------|
| RSK-01 | Schedule | Estimasi linier molor (scope creep, multirole) | 4 | 3 | 12 | High | Mitigate | Milestone fase fleksibel; grooming rutin; priomon phase F1; syncting call singkat per pekan |
| RSK-02 | Schedule | Ketergantungan FE menunggu endpoint BE | 4 | 3 | 12 | High | Mitigate | Kontrak props Inertia disepakati (GIT_FLOW), FE mock props saat BE belum siap |
| RSK-03 | Data | Anomali/data kotor di `classicmodels` (spasi tepi 7 kolom/52 baris, charset latin1) | 4 | 2 | 8 | Low | Mitigate | **Selesai** — `DataCleaner` via migration + `data:quality`; angka acuan dari dataset bersih |
| RSK-04 | Data | Angka dashboard beda dengan ekspektasi manajemen | 3 | 3 | 9 | Medium | Mitigate | Validasi silang vs query baseline; UAT dari fase F1; screenshot referensi |
| RSK-05 | Security | Threat (login brute, SQL injection) | 3 | 4 | 12 | High → Medium | Mitigate | **Mitigasi diterapkan**: fail2ban (sshd jail), UFW LIMIT port 22, key-only SSH (ed25519), DB & web bind 127.0.0.1, `APP_DEBUG=false`; residual: security test manual sebelum launch |
| RSK-06 | Security | Secret bocor ke repo/commit history | 3 | 4 | 12 | High → Medium | Mitigate | `.env` gitignored; key SSH RSA lama sudah diganti ed25519 & dihapus dari server; rotation policy; Gitleaks secret scan aktif di CI (`deploy.yml`) |
| RSK-07 | Performance | Query agregat lambat saat data besar | 3 | 3 | 9 | Medium | Mitigate | Cache (PB-07), index, load test threshold (PB-35) |
| RSK-08 | Performance | Load tinggi / scaling tidak siap | 2 | 3 | 6 | Medium | Mitigate | App stateless; Redis session; optional load balancer |
| RSK-09 | Scope | Scope request stakeholder bertambah (fitur baru) | 4 | 2 | 8 | Medium | Mitigate | Semua request masuk backlog; MoSCoW re-prioritas; "outside MVP" dicatat utk fase 2 |
| RSK-10 | Team | Kapasitas BE/FE terbatas (tim kecil) | 3 | 3 | 9 | Medium | Mitigate | WIP limit kanban; paring code; jika perlu, scope MVP dikurus |
| RSK-11 | Tech | Versi baru Laravel/Inertia/Vue breaking change | 2 | 2 | 4 | Low | Mitigate | Pin versi di `package.json`/`composer.lock`; Dependabot aktif (`.github/dependabot.yml`); test di CI/staging dulu |
| RSK-12 | Tech | Inertia & chart lib bug/kompatibilitas | 2 | 2 | 4 | Low | Mitigate | Upgrade bertahap; fallback chart sederhana bila perlu |
| RSK-13 | Ops | Backup gagal/tidak restore-able | 2 | 4 | 8 | Medium | Mitigate | **Backup otomatis**: `mysqldump` harian 02:00, retensi 7 hari, di `/var/backups/axon-sales-report/`; sisa: test-restore rutin & dokumentasi runbook |
| RSK-14 | Ops | Environ staging tidak sinkron dgn prod | 2 | 3 | 6 | Medium | Mitigate | Deploy pipeline sama untuk staging/prod (enkripsi env) |
| RSK-15 | Stakeholder | Availability stakeholder utk UAT terlambat | 3 | 2 | 6 | Medium | Mitigate | Jadwal UAT sejak M/F1; approval bertahap (script & demo video) |
| RSK-16 | Data/legal | Data PII nyata tak sengaja masuk staging | 1 | 4 | 4 | Low | Mitigate | Staging pakai data anonim; aturan data (SEC-22/24) |

## 3. Kriteria Pemicu & Respon (Trigger)

| Skor | Level | Pemicu misal | Respon |
|------|-------|--------------|--------|
| 16–25 | Critical | 2 issue High terbuka & close deadline | Lift untuk PM + stakeholder; pinjam resource; re-cut scope |
| 10–15 | High | Threat TM-10 ditemukan tak berfungsi; backlog makin bias | Fix segera; prioritaskan item terkait; reviu PD | plan |
| 5–9 | Medium | Data anomali muncul; load test melewati threshold | Mitigasi terjadwal; jangan tunda ganda sepekan |
| 1–4 | Low | Minor issue, versi baru | Dicatat; ditangani saat ada billerata; monitoring |

## 4. Risiko yang Di-ACCEPT / Transfer

- **Accept**: kebijakan perangkat lunak open-source (lisensi, TOS) — diterima selama tidak komersial di luar ketentuan.
- **Transfer**: backup/hosting disaster — seja kontrak penyedia infra (uptime SLA 99.5%) bila prod dipakai bisnis.
- **Accept (jaga)**: kemungkinan data tidak 100% sama dgn produksi mereka (dump contoh) — komunikasikan ke stakeholder.

## 5. Review & Update

- Review di tiap **batch demo/retro ringan** (tiap fase F1..F4).
- Tambahkan risiko baru saat muncul dalam sprint/issue (dari ticket, kode, environment).
- Setelah insiden nyata: evaluasi lagi (tambah trigger atau naikkan skor).

## 6. Escalation Path

```
Team dev → PM (risiko teknis/tim/scope)
PM → stakeholder (perubahan scope / availability UAT)
PM → infra/vendor (ops & SLA)
Security Severity High/Critical → segera laporkan ke PM + jangan wait sprint bug
```

## Lampiran: Respon cepat bila insiden tertentu terjadi

| Insiden | Tindakan 15 menit pertama |
|---------|---------------------------|
| App down / error 5xx | Cek log & health → restart service → inform PM; runbook runbook update |
| Brute force terlihat | fail2ban auto-ban; cek `fail2ban-client status sshd`; rotasi kredensial; analisis audit log |
| Longgar access (mis. viewer bisa export) | Revoke role/patch middleware; verifikasi matrix role ke semua route |
| Backup gagal | Alert; re-run; verifikasi restore terakhir; root cause |
