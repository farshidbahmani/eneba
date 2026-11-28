# Discovery storefront verification on PostgreSQL (port 5433 trust cluster).
$ErrorActionPreference = "Stop"
$BackendRoot = Split-Path -Parent $PSScriptRoot
$AdminRoot = Join-Path (Split-Path -Parent $BackendRoot) "admin"
$pgBin = "C:\Program Files\PostgreSQL\18\bin"
$dataDir = Join-Path $BackendRoot "var\pg-verify"

if (-not (Test-Path "$dataDir\PG_VERSION")) {
    & "$pgBin\initdb.exe" -D $dataDir -U eneba -A trust -E UTF8 --locale=C
    Add-Content "$dataDir\postgresql.conf" "`nport = 5433"
}

$running = Test-NetConnection 127.0.0.1 -Port 5433 -WarningAction SilentlyContinue
if (-not $running.TcpTestSucceeded) {
    & "$pgBin\pg_ctl.exe" -D $dataDir -l "$dataDir\server.log" -o "-p 5433" start
    Start-Sleep -Seconds 2
}

& "$pgBin\psql.exe" -h 127.0.0.1 -p 5433 -U eneba -d postgres -c "DROP DATABASE IF EXISTS eneba_marketplace"
& "$pgBin\psql.exe" -h 127.0.0.1 -p 5433 -U eneba -d postgres -c "CREATE DATABASE eneba_marketplace"

$dbUrl = "postgresql://eneba@127.0.0.1:5433/eneba_marketplace?serverVersion=18"

Push-Location $AdminRoot
$env:DATABASE_URL = $dbUrl
php bin/console doctrine:migrations:migrate --no-interaction
Pop-Location

Push-Location $BackendRoot
$env:DATABASE_URL = $dbUrl
php bin/phpunit -c phpunit.postgresql.xml.dist
php bin/phpunit tests/Discovery/StorefrontDiscoveryTest.php
Pop-Location

Write-Host "PostgreSQL verification complete."