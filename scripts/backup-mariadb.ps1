#Script para generar respaldos a la carpeta BACKUPS

$ErrorActionPreference = "Stop"

$DumpExe = "C:\xampp\mysql\bin\mysqldump.exe"
$DbHost = "127.0.0.1"
$DbPort = "3306"
$DbName = "nuam_mantenedor"
$DbUser = "root"

$BackupDir = [System.IO.Path]::GetFullPath(
    (Join-Path $PSScriptRoot "..\backups")
)

if (-not (Test-Path $DumpExe)) {
    throw "No se encontró mysqldump: $DumpExe"
}

New-Item -ItemType Directory -Force -Path $BackupDir | Out-Null

$timestamp = Get-Date -Format "yyyyMMdd-HHmmss"
$outputFile = Join-Path $BackupDir "nuam-$timestamp.sql"

& $DumpExe `
    "--host=$DbHost" `
    "--port=$DbPort" `
    "--user=$DbUser" `
    "--single-transaction" `
    "--routines" `
    "--events" `
    "--triggers" `
    "--result-file=$outputFile" `
    $DbName

if ($LASTEXITCODE -ne 0) {
    Remove-Item $outputFile -ErrorAction SilentlyContinue
    throw "El respaldo falló. Revisa el usuario, contraseña y que MariaDB esté iniciado."
}

Write-Host "Respaldo creado: $outputFile"

<#
    COMANDO PARA CORRER EL SCRIPT:
    
    powershell -NoProfile -ExecutionPolicy Bypass -File .\scripts\backup-mariadb.ps1
#>