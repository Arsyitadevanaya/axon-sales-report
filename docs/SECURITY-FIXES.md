# Perbaikan Keamanan Server & SSH — 2026-10-06

Dokumentasi perubahan keamanan yang dilakukan pada VM Azure (`vm-axon-dev`,
`dev-axon-kel7.indonesiacentral.cloudapp.azure.com`) untuk deploy
`axon-sales-report` di `/var/www/axon-sales-report`.

Tidak ada perubahan source code aplikasi (PHP/Laravel). Semua perubahan ada di
layer infrastruktur/konfigurasi.

## 1. Port MySQL 3307 tidak lagi terekspos publik

- **File**: `docker-compose.yml` (lokal & server)
- **Sebelum**: `- "${APP_DB_PORT_HOST:-3307}:3306"` → listen `0.0.0.0:3307`P
- **Sesudah**: `- "127.0.0.1:${APP_DB_PORT_HOST:-3307}:3306"` → listen `127.0.0.1:3307`
- **Aksi server**: container `axon-sales-report-mysql-1` di-recreate
- **Verifikasi**: `ss -tln | grep 3307` → `127.0.0.1:3307`

## 2. Port web 8000 tidak lagi terekspos publik

- **File**: `docker-compose.yml` (lokal & server)
- **Sebelum**: `- "${APP_PORT_HOST:-8000}:80"` → listen `0.0.0.0:8000`
- **Sesudah**: `- "127.0.0.1:${APP_PORT_HOST:-8000}:80"` → listen `127.0.0.1:8000`
- **Aksi server**: container `axon-sales-report-web-1` di-recreate
- **Akses publik**: tetap lewat reverse proxy nginx host, `https://webaxon.dev` (HTTP 200)

## 3. Proteksi SSH (fail2ban + rate limit UFW)

- **fail2ban**: paket di-install, service enabled, jail `sshd` aktif
  (auto-ban IP yang gagal login berulang)
- **UFW**: rule `22/tcp ALLOW IN Anywhere` diganti `22/tcp LIMIT Anywhere`
- **Lokasi**: server VM Azure saja (tidak ada perubahan file lokal)

## 4. Hardening konfigurasi sshd

- **File baru** (server): `/etc/ssh/sshd_config.d/99-hardening.conf`
- **Isi**:

```
PermitRootLogin no
X11Forwarding no
AllowAgentForwarding no
AllowTcpForwarding no
MaxAuthTries 4
```

- `sshd` di-reload; verifikasi via `sshd -T` sudah menerapkan nilai baru

## Verifikasi akhir

- Login SSH key-based masih berfungsi
- `https://webaxon.dev` return HTTP 200
- `ss -tln`: port 3307 & 8000 hanya di `127.0.0.1`

## Tambahan 2026-10-06 (lanjutan)

### 5. SSH key RSA diganti ed25519

- Key baru: `~/.ssh/vm-axon-dev_ed25519` (fingerprint `SHA256:Bni8YzxvBAI3es/KINTWBlUeiRvJZhHctP+2bVKj9t8`)
- Public key sudah masuk `~/.ssh/authorized_keys` di server
- Key ssh-rsa lama sudah dihapus dari `authorized_keys` (backup: `authorized_keys.bak`)
- GitHub Actions Secret `SSH_KEY` sudah diupdate ke private key baru
- Diuji: login via key baru OK, site HTTP 200

### 6. `APP_ENV=production`, `APP_DEBUG=false` (server)

- `.env` server: `APP_ENV=production`, `APP_DEBUG=false`
- `docker-compose.yml`: `APP_ENV: ${APP_ENV:-local}`, `APP_DEBUG: ${APP_DEBUG:-true}`
  (env dibaca dari `.env`, default tetap aman untuk development lokal)
- Container di-recreate; diverifikasi dari dalam container: `production` / `false`
- File lokal `.env` tetap `local`/`true` untuk development

### 7. Backup database otomatis

- Script: `/usr/local/bin/backup-axon-db.sh` (mysqldump + gzip, retensi 7 hari)
- Cron: `/etc/cron.d/axon-db-backup`, jalan harian jam 02:00
- Output: `/var/backups/axon-sales-report/` + `backup.log`
- Sudah dites sekali, berhasil

### 8. NSG Azure port 22

- Sempat dibatasi ke IP `103.255.109.229`, lalu dikembalikan ke `Any`
  (agar GitHub Actions tetap bisa auto-deploy). Perlindungan berlapis tetap
  aktif: fail2ban, UFW LIMIT, key-only auth, root login off.

## TODO / rekomendasi lanjutan

- [x] SSH key ed25519
- [x] `APP_ENV=production`, `APP_DEBUG=false`
- [x] Backup otomatis DB
- [ ] Update rutin OS & image Docker
- [ ] Monitoring/alerting login gagal
