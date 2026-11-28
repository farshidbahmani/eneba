# Reset password for an existing admin user (wraps app:admin:reset-password).
param(
    [Parameter(Mandatory = $true)]
    [string] $Email,
    [Parameter(Mandatory = $true)]
    [string] $Password
)

$ErrorActionPreference = 'Stop'
if ($Password.Length -lt 12) {
    Write-Error 'Password must be at least 12 characters.'
}

$AdminRoot = Split-Path -Parent $PSScriptRoot
Push-Location $AdminRoot
try {
    & php bin/console app:admin:reset-password "--email=$Email" "--password=$Password"
    if ($LASTEXITCODE -ne 0) {
        exit $LASTEXITCODE
    }
} finally {
    Pop-Location
}