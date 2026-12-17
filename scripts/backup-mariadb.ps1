$envFile = Join-Path $PSScriptRoot "..\.env"
$backupDir = Join-Path $PSScriptRoot "..\backups"
$dumpExe = "C:\xampp\mysql\bin\mysqldump.exe"

New-Item -ItemType Directory -Force -Path $backupDir | Out-Null

$values = @{}

Get-Content $envFile | ForEach-Object {
    if ($_ -match '^([^=]+)=(.*)$') {
        $key = $matches[1].Trim()
        $value = $matches[2].Trim()

        if (($value.StartsWith('"') -and $value.EndsWith('"')) -or
            ($value.StartsWith("'") -and $value.EndsWith("'"))) {
            $value = $value.Substring(1, $value.Length - 2)
        }

        $values[$key] = $value
    }
}

$date = Get-Date -Format "yyyyMMdd-HHmmss"
$output = Join-Path $backupDir "nuam-$date.sql"
$optionFile = Join-Path $env:TEMP "nuam-mariadb-$([guid]::NewGuid()).cnf"

@"
[client]
host=$($values['DB_HOST'])
port=$($values['DB_PORT'])
user=$($values['DB_USERNAME'])
password=$($values['DB_PASSWORD'])
"@ | Set-Content -Encoding ascii $optionFile

try {
    & $dumpExe `
        "--defaults-extra-file=$optionFile" `
        --single-transaction `
        --routines `
        --events `
        --triggers `
        "--databases" `
        $values['DB_DATABASE'] `
        "--result-file=$output"

    if ($LASTEXITCODE -ne 0) {
        throw "mysqldump terminó con el código $LASTEXITCODE"
    }

    Write-Host "Backup creado: $output"

    $cutoff = (Get-Date).AddDays(-14)
    Get-ChildItem $backupDir -Filter "nuam-*.sql" |
        Where-Object LastWriteTime -lt $cutoff |
        Remove-Item -Force
}
finally {
    Remove-Item -Force $optionFile -ErrorAction SilentlyContinue
}