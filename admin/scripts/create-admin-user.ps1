# Create an admin panel user (wraps Symfony app:admin:create-user).
# Requires admin migrations applied and DATABASE_URL configured (admin/.env.local).
param(
    [Parameter(Mandatory = $true)]
    [string] $Email,
    [ValidateSet('ROLE_SUPER_ADMIN', 'ROLE_ADMIN', 'ROLE_CONTENT_MANAGER', 'ROLE_SEO_MANAGER')]
    [string] $Role = 'ROLE_SUPER_ADMIN',
    [string] $Password = ''
)

$ErrorActionPreference = 'Stop'
$AdminRoot = Split-Path -Parent $PSScriptRoot

if ($Password -eq '' -and $env:ADMIN_BOOTSTRAP_PASSWORD) {
    $Password = $env:ADMIN_BOOTSTRAP_PASSWORD
}

Push-Location $AdminRoot
try {
    $consoleArgs = @(
        'bin/console',
        'app:admin:create-user',
        "--email=$Email",
        "--role=$Role"
    )
    if ($Password -ne '') {
        $consoleArgs += "--password=$Password"
    }

    & php @consoleArgs
    if ($LASTEXITCODE -ne 0) {
        exit $LASTEXITCODE
    }
} finally {
    Pop-Location
}