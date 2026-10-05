#!/bin/sh
set -e

if [ ! -d node_modules ] || [ package-lock.json -nt node_modules/.package-lock.json ]; then
    npm install
fi

rm -f public/hot

npm run build

echo "[OK] Aset frontend selesai di-build."
