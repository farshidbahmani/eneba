# One-time major upgrade: PostgreSQL 16 Docker volume -> PostgreSQL 18 new volume (pg_dump / pg_restore).
# Does NOT run docker compose down -v. Leaves eneba-marketplace_postgres_data untouched as backup.
#
# Usage (from repository root):
#   .\docker\postgres\migrate-16-to-18.ps1
#
param(
    [string]$ProjectName = "eneba-marketplace",
    [string]$DbName = "eneba",
    [string]$DbUser = "eneba_user",
    [string]$DbPassword = "EnebaPass123"
)

$ErrorActionPreference = "Stop"

$OldVolume = "${ProjectName}_postgres_data"
$NewVolume = "${ProjectName}_postgres_data_v18"
$BackupDir = Join-Path $PSScriptRoot "..\..\var\backups"
$DumpFile = Join-Path $BackupDir ("pg16-to-18-" + (Get-Date -Format "yyyyMMdd-HHmmss") + ".dump")
New-Item -ItemType Directory -Force -Path $BackupDir | Out-Null

Write-Host "Stopping application services (volumes are kept)..."
docker compose stop backend admin backend-worker nginx frontend postgres 2>$null

$null = docker volume inspect $OldVolume 2>&1
if ($LASTEXITCODE -ne 0) {
    Write-Error "Old volume '$OldVolume' not found. For a fresh install use: docker compose up -d postgres"
}

function Wait-Postgres {
    param([string]$Container, [string]$User, [string]$Database)
    for ($i = 0; $i -lt 45; $i++) {
        docker exec $Container pg_isready -U $User -d $Database 2>$null | Out-Null
        if ($LASTEXITCODE -eq 0) {
            return $true
        }
        Start-Sleep -Seconds 2
    }
    return $false
}

Write-Host "Dumping from PostgreSQL 16 (volume $OldVolume)..."
docker rm -f "${ProjectName}-pg16-migrate" 2>$null | Out-Null
docker run -d --name "${ProjectName}-pg16-migrate" `
    -v "${OldVolume}:/var/lib/postgresql/data" `
    -e POSTGRES_PASSWORD=$DbPassword `
    postgres:16-alpine | Out-Null

if (-not (Wait-Postgres -Container "${ProjectName}-pg16-migrate" -User $DbUser -Database $DbName)) {
    docker rm -f "${ProjectName}-pg16-migrate" | Out-Null
    Write-Error "PG16 migrate container did not become ready."
}

docker exec "${ProjectName}-pg16-migrate" pg_dump -U $DbUser -d $DbName -Fc -f /tmp/migrate.dump
docker cp "${ProjectName}-pg16-migrate:/tmp/migrate.dump" $DumpFile
docker rm -f "${ProjectName}-pg16-migrate" | Out-Null
Write-Host "Dump saved: $DumpFile"

if (-not (docker volume inspect $NewVolume 2>$null)) {
    docker volume create $NewVolume | Out-Null
} else {
    Write-Host "Volume $NewVolume already exists; restore will apply on top of existing cluster files."
}

Write-Host "Restoring into PostgreSQL 18 (volume $NewVolume)..."
docker rm -f "${ProjectName}-pg18-migrate" 2>$null | Out-Null
docker run -d --name "${ProjectName}-pg18-migrate" `
    -v "${NewVolume}:/var/lib/postgresql/data" `
    -e POSTGRES_USER=$DbUser `
    -e POSTGRES_PASSWORD=$DbPassword `
    -e POSTGRES_DB=$DbName `
    postgres:18-alpine | Out-Null

if (-not (Wait-Postgres -Container "${ProjectName}-pg18-migrate" -User $DbUser -Database $DbName)) {
    docker rm -f "${ProjectName}-pg18-migrate" | Out-Null
    Write-Error "PG18 migrate container did not become ready."
}

docker cp $DumpFile "${ProjectName}-pg18-migrate:/tmp/migrate.dump"
docker exec "${ProjectName}-pg18-migrate" pg_restore -U $DbUser -d $DbName --no-owner --no-acl /tmp/migrate.dump 2>&1 | ForEach-Object {
    if ($_ -match 'ERROR') { Write-Warning $_ } else { Write-Host $_ }
}
docker rm -f "${ProjectName}-pg18-migrate" | Out-Null

Write-Host ""
Write-Host "Migration finished."
Write-Host "  Backup dump: $DumpFile"
Write-Host "  PG16 volume (unchanged): $OldVolume"
Write-Host "  PG18 volume (active):    $NewVolume"
Write-Host "Start stack: docker compose up -d --build"