# Create database on PostgreSQL 5432 and run all DDL from admin (migrations only).
$ErrorActionPreference = "Stop"
$pgBin = "C:\Program Files\PostgreSQL\18\bin"
$BackendRoot = Split-Path -Parent $PSScriptRoot
$AdminRoot = Join-Path (Split-Path -Parent $BackendRoot) "admin"

if (-not $env:PGPASSWORD) {
    Write-Error "Set PGPASSWORD to your PostgreSQL superuser password (same as pgAdmin), then re-run this script."
}

$encodedPassword = [uri]::EscapeDataString($env:PGPASSWORD)
$dbUrl = "postgresql://eneba_user:${encodedPassword}@127.0.0.1:5432/eneba?serverVersion=18"
& "$pgBin\psql.exe" -U postgres -h 127.0.0.1 -p 5432 -d postgres -c "SELECT 1" | Out-Null
$exists = (& "$pgBin\psql.exe" -U postgres -h 127.0.0.1 -p 5432 -d postgres -tAc "SELECT 1 FROM pg_database WHERE datname = 'eneba_marketplace'").Trim()
if ($exists -ne "1") {
    & "$pgBin\psql.exe" -U postgres -h 127.0.0.1 -p 5432 -d postgres -c "CREATE DATABASE eneba_marketplace"
}

Push-Location $AdminRoot
$env:DATABASE_URL = $dbUrl
php bin/console doctrine:migrations:migrate --no-interaction
Pop-Location

Write-Host "Migrations applied from admin/. Load catalog and storefront data via the admin panel. Set DATABASE_URL in backend/.env.local and admin/.env.local."