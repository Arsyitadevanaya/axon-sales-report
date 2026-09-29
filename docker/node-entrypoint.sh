#!/bin/sh
set -e

# Install dependencies if needed
if [ ! -d node_modules ] || [ package-lock.json -nt node_modules/.package-lock.json ]; then
  npm install
fi

# Fix public/hot to use HTTPS (Vite writes HTTP by default)
echo 'https://dev-axon-kel4.indonesiacentral.cloudapp.azure.com:5173' > /var/www/html/public/hot

# Run Vite dev server
exec npm run dev -- --host 0.0.0.0
