# Creates .env from .env.example with random secrets.
# Usage: powershell -ExecutionPolicy Bypass -File scripts/init-env.ps1 you@example.com
param([Parameter(Mandatory = $true)][string]$AdminEmail)
$ErrorActionPreference = 'Stop'
$root = Split-Path $PSScriptRoot -Parent
$target = Join-Path $root '.env'
if (Test-Path $target) { throw '.env already exists; nothing changed.' }

function New-RandomBytes([int]$Count) {
    $bytes = New-Object byte[] $Count
    $rng = [Security.Cryptography.RandomNumberGenerator]::Create()
    $rng.GetBytes($bytes)
    $rng.Dispose()
    , $bytes
}
function New-Hex([int]$Count) { [BitConverter]::ToString((New-RandomBytes $Count)).Replace('-', '').ToLower() }

$values = @{
    APP_KEY          = 'base64:' + [Convert]::ToBase64String((New-RandomBytes 32))
    DB_PASSWORD      = New-Hex 16
    DB_ROOT_PASSWORD = New-Hex 16
    ADMIN_EMAIL      = $AdminEmail
    ADMIN_PASSWORD   = New-Hex 10
}
$lines = [IO.File]::ReadAllLines((Join-Path $root '.env.example')) | ForEach-Object {
    $name = ($_ -split '=', 2)[0]
    if ($values.ContainsKey($name)) { "$name=$($values[$name])" } else { $_ }
}
# No BOM and LF line endings, so Docker reads the file correctly.
[IO.File]::WriteAllText($target, (($lines -join "`n") + "`n"), (New-Object Text.UTF8Encoding $false))
Write-Host 'Created .env. The admin password is the ADMIN_PASSWORD line in that file.'
