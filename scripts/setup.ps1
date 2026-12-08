<#
.SYNOPSIS
    SOSLINK Quick Setup & Runner (Windows PowerShell)
.EXAMPLE
    powershell -ExecutionPolicy Bypass -File scripts\setup.ps1
    powershell -ExecutionPolicy Bypass -File scripts\setup.ps1 -CheckOnly
#>
param(
    [switch]$CheckOnly,
    [int]$Port = 8000
)

$ErrorActionPreference = "Stop"
$RootDir = Split-Path -Parent $PSScriptRoot
Set-Location $RootDir

Write-Host "=== SOSLINK Setup (Windows) ===" -ForegroundColor Cyan

# 1. Siapkan .env bila belum ada
if (-not (Test-Path ".env")) {
    Copy-Item ".env.example" ".env"
    Write-Host "[INFO] File .env baru dibuat dari .env.example." -ForegroundColor Yellow
    $inputUrl = Read-Host "Tempel DATABASE_URL Supabase Anda (atau tekan Enter untuk edit .env manual nanti)"
    if (-not [string]::IsNullOrWhiteSpace($inputUrl)) {
        if ($inputUrl -like "postgres*" -and $inputUrl -notlike "*sslmode=*") {
            $sep = if ($inputUrl.Contains("?")) { "&" } else { "?" }
            $inputUrl = "${inputUrl}${sep}sslmode=require"
        }
        @(
            "APP_ENV=local",
            "DATABASE_URL=$inputUrl"
        ) | Set-Content -Path ".env" -Encoding UTF8
        Write-Host "[OK] DATABASE_URL berhasil disimpan ke .env" -ForegroundColor Green
    } else {
        Write-Host "[WARN] Silakan edit file .env lalu isi DATABASE_URL Supabase Anda." -ForegroundColor Yellow
    }
}

# 2. Cari php.exe di PATH atau lokasi umum Windows (PHP, XAMPP, Laragon)
$phpBin = $null
$cmd = Get-Command php -ErrorAction SilentlyContinue
if ($cmd) {
    $phpBin = $cmd.Source
} else {
    $candidates = @(
        "C:\php\php.exe",
        "C:\xampp\php\php.exe"
    )
    $laragon = Get-ChildItem "C:\laragon\bin\php\*\php.exe" -ErrorAction SilentlyContinue | Sort-Object FullName -Descending | Select-Object -First 1
    if ($laragon) { $candidates += $laragon.FullName }
    foreach ($c in $candidates) {
        if (Test-Path $c) { $phpBin = $c; break }
    }
}

if (-not $phpBin) {
    Write-Host "[WARN] php.exe tidak ditemukan di sistem ini." -ForegroundColor Yellow
    if (Get-Command docker -ErrorAction SilentlyContinue) {
        Write-Host "[INFO] Docker terdeteksi! Menjalankan tanpa install PHP via: docker compose up --build" -ForegroundColor Cyan
        if (-not $CheckOnly) {
            docker compose up --build
        }
        exit 0
    }
    Write-Host "[FAIL] Pasang PHP 8.4 / XAMPP / Laragon (dan aktifkan extension=pdo_pgsql di php.ini), atau pasang Docker Desktop." -ForegroundColor Red
    exit 1
}

# 3. Jalankan doctor.php
& $phpBin "scripts\doctor.php"
if ($LASTEXITCODE -ne 0) {
    exit $LASTEXITCODE
}

if ($CheckOnly) {
    exit 0
}

# 4. Jalankan server pengembangan lokal
Write-Host ""
Write-Host "[OK] Menjalankan SOSLINK di http://127.0.0.1:$Port (tekan Ctrl+C untuk berhenti)" -ForegroundColor Green
& $phpBin -S "127.0.0.1:$Port" -t public
