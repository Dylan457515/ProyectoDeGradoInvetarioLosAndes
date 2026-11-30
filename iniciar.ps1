$ErrorActionPreference = 'Stop'
Set-Location -LiteralPath $PSScriptRoot

if (-not (Test-Path -LiteralPath '.env')) {
    function New-RandomBytes {
        $bytes = New-Object byte[] 32
        $rng = [Security.Cryptography.RandomNumberGenerator]::Create()
        try { $rng.GetBytes($bytes) } finally { $rng.Dispose() }
        return ,$bytes
    }

    $variables = Get-Content -LiteralPath '.env.example'
    $variables = foreach ($line in $variables) {
        if ($line -eq 'APP_KEY=') {
            "APP_KEY=base64:$([Convert]::ToBase64String((New-RandomBytes)))"
        } elseif ($line -match '^(DB_PASSWORD|DB_ROOT_PASSWORD|DB_AUDITORIA_PASSWORD|AUDIT_SYNC_PASSWORD|AUDIT_ROOT_PASSWORD)=$') {
            "$line$([BitConverter]::ToString((New-RandomBytes)).Replace('-', '').ToLowerInvariant())"
        } else {
            $line
        }
    }
    $variables | Set-Content -LiteralPath '.env' -Encoding ASCII
}

$composeArgs = @('compose')
if (Select-String -LiteralPath '.env' -Pattern '^CONTROL_PRONOSTICO_ML=true$' -Quiet) {
    $composeArgs += @('--profile', 'experimental')
}

docker @composeArgs up -d --build
if ($LASTEXITCODE -ne 0) { exit $LASTEXITCODE }
docker @composeArgs ps
