#!/bin/sh
set -e

# =============================================================================
#  Build aset frontend SEKALI, lalu container selesai.
#
#  Kenapa bukan `npm run dev`?
#
#  Dev server Vite di server tidak pernah dipakai. Halaman hanya perlu tampil
#  dengan aset hasil build, dan orang yang mengedit kode berada di laptop yang
#  deploy lewat git. Selain tidak berguna, menjalankan Vite di domain publik
#  memaksa kita mengaktifkan HTTPS untuk Vite, padahal TLS sudah diurus certbot
#  di nginx host. Jadi Vite sekarang tidak pernah pegang sertifikat.
#
#  Konsekuensi: port 5173 tidak perlu diekspos sama sekali.
# =============================================================================

if [ ! -d node_modules ] || [ package-lock.json -nt node_modules/.package-lock.json ]; then
    npm install
fi

# public/hot menandai "ada dev server". Kalau file ini tertinggal, Laravel
# tetap meminta asset dari Vite padahal sudah tidak ada, hasilnya 404.
# `git reset --hard` di deploy TIDAK menghapus file untracked, jadi satu sisa
# dari stack dev lama cukup untuk membuat halaman rusak terus-menerus.
rm -f public/hot

# Build gagal -> exit non-zero -> service `web` tidak start, karena web
# bergantung pada node selesai dengan sukses (lihat docker-compose.yml).
# Jadi deploy berhenti dengan pesan jelas, bukan menyisakan halaman setengah
# jadi yang tidak ada rollback-nya.
npm run build

echo "[OK] Aset frontend selesai di-build."