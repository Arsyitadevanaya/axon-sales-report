<#
.SYNOPSIS
    Setup environment Axon Sales Dashboard untuk developer baru.

.DESCRIPTION
    Menjalankan rangkaian: cek prasyarat, install dependency, siapkan file .env,
    import dataset classicmodels, jalankan migration + seeder, lalu verifikasi
    kebersihan data.

.PARAMETER Reset
    Jatuhkan dan buat ulang database classicmodels sebelum import.
    Default: database yang sudah ada dipertahankan, import dilewati.

.PARAMETER SkipSeed
    Lewati pembuatan user admin/analyst/viewer.

.EXAMPLE
    .\setup.ps1
    .\setup.ps1 -Reset
#>
[CmdletBinding()]
param(
    [switch]$Reset,
    [switch]$SkipSeed
)

$ErrorActionPreference = 'Stop'
$root = $PSScriptRoot
$dump = Join-Path $root 'source\axon_sales_mysql.sql'
$dbName = 'classicmodels'

function Write-Step {
    param([string]$Message)
    Write-Host ''
    Write-Host "==> $Message" -ForegroundColor Cyan
}

function Write-Ok {
    param([string]$Message)
    Write-Host "    [OK] $Message" -ForegroundColor Green
}

function Write-Warn {
    param([string]$Message)
    Write-Host "    [!]  $Message" -ForegroundColor Yellow
}

Write-Step 'Memeriksa prasyarat'

$missing = @()

foreach ($cmd in @('php', 'composer', 'node', 'npm', 'mysql')) {
    if (-not (Get-Command $cmd -ErrorAction SilentlyContinue)) { $missing += $cmd }
}

if ($missing.Count -gt 0) {
    Write-Host "    Command tidak ditemukan: $($missing -join ', ')" -ForegroundColor Red
    exit 1
}

Write-Ok 'PHP, Composer, Node, npm, mysql tersedia'

if (-not (Test-Path $dump)) {
    Write-Host "    File dump tidak ditemukan: $dump" -ForegroundColor Red
    exit 1
}

Write-Ok "Dataset ditemukan ($([math]::Round((Get-Item $dump).Length / 1KB, 1)) KB)"

Write-Step 'Menyiapkan .env'

if (-not (Test-Path (Join-Path $root '.env'))) {
    Copy-Item (Join-Path $root '.env.example') (Join-Path $root '.env')
    Write-Ok '.env dibuat dari .env.example'
} else {
    Write-Ok '.env sudah ada'
}

$envFile = Join-Path $root '.env'
$envBody = Get-Content $envFile -Raw

$envBody = [regex]::Replace($envBody, '(?m)^#?\s*APP_NAME=.*$', 'APP_NAME="Axon Sales Dashboard"')
$envBody = [regex]::Replace($envBody, '(?m)^#?\s*APP_URL=.*$', 'APP_URL=http://localhost:8000')
$envBody = [regex]::Replace($envBody, '(?m)^#?\s*DB_CONNECTION=.*$', 'DB_CONNECTION=mysql')
$envBody = [regex]::Replace($envBody, '(?m)^#?\s*DB_HOST=.*$', 'DB_HOST=127.0.0.1')
$envBody = [regex]::Replace($envBody, '(?m)^#?\s*DB_PORT=.*$', 'DB_PORT=3306')
$envBody = [regex]::Replace($envBody, '(?m)^#?\s*DB_DATABASE=.*$', "DB_DATABASE=$dbName")

Set-Content -Path $envFile -Value $envBody -NoNewline
Write-Ok ".env diarahkan ke MySQL / $dbName"

if ($envBody -notmatch '(?m)^APP_KEY=.+$') {
    Write-Ok 'Membuat APP_KEY'
    php artisan key:generate --force | Out-Null
}

Write-Step 'Install dependency'

composer install --no-interaction --quiet
Write-Ok 'composer install selesai'

npm install --silent
Write-Ok 'npm install selesai'

Write-Step 'Menyiapkan database'

$probe = 'SELECT SCHEMA_NAME FROM information_schema.SCHEMATA WHERE SCHEMA_NAME=''' + $dbName + ''';'
$exists = mysql -u root -N -B -e $probe

if ($exists -and $Reset) {
    Write-Warn "Menghapus database $dbName (--Reset)"
    $drop = 'DROP DATABASE IF EXISTS `' + $dbName + '`;'
    mysql -u root -e $drop
    if ($LASTEXITCODE -ne 0) { throw 'Gagal menghapus database' }
    $exists = $null
}

if (-not $exists) {
    Write-Host '    Mengimpor source\axon_sales_mysql.sql ...'
    cmd /c "mysql -u root --default-character-set=utf8mb4 < `"$dump`""
    if ($LASTEXITCODE -ne 0) { throw "Import dump gagal (exit $LASTEXITCODE)" }

    $countSql = 'SELECT (SELECT COUNT(*) FROM customers) + (SELECT COUNT(*) FROM employees)
                 + (SELECT COUNT(*) FROM offices) + (SELECT COUNT(*) FROM orderdetails)
                 + (SELECT COUNT(*) FROM orders) + (SELECT COUNT(*) FROM payments)
                 + (SELECT COUNT(*) FROM productlines) + (SELECT COUNT(*) FROM products);'
    $rows = (mysql -u root -N -B $dbName -e $countSql).Trim()

    if ($rows -ne '3864') {
        throw "Import tidak lengkap: $rows baris, seharusnya 3864. Database dibiarkan apa adanya, periksa manual."
    }

    Write-Ok 'Dataset classicmodels di-import (3864 baris)'
} else {
    Write-Warn "Database $dbName sudah ada, import dilewati (gunakan -Reset untuk memuat ulang)"
}

Write-Step 'Menjalankan migration & seeder'

php artisan config:clear | Out-Null
php artisan migrate --force
php artisan config:clear | Out-Null

if (-not $SkipSeed) {
    php artisan db:seed --force
    Write-Ok 'User admin / analyst / viewer dibuat'
}

Write-Step 'Verifikasi'

$npm = npm audit --audit-level=critical 2>&1
if ($LASTEXITCODE -ne 0) {
    Write-Warn 'npm audit menemukan temuan (lihat SECURITY.md SEC-15)'
}

php artisan data:quality
$quality = $LASTEXITCODE

if ($quality -ne 0) {
    Write-Host ''
    Write-Host 'Setup selesai, tetapi pemeriksaan data gagal. Perbaiki sebelum lanjut.' -ForegroundColor Red
    exit $quality
}

Write-Host ''
Write-Host 'Setup selesai.' -ForegroundColor Green
Write-Host "  Login : admin@axon.test / analyst@axon.test / viewer@axon.test"
Write-Host "  Start : composer run dev  lalu buka http://localhost:8000"
Write-Host ''
