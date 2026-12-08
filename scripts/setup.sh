#!/usr/bin/env bash
set -euo pipefail

# SOSLINK Quick Setup & Runner (Linux / macOS)
# Penggunaan:
#   bash scripts/setup.sh            # Siapkan .env, cek koneksi, lalu jalankan server lokal :8000
#   bash scripts/setup.sh --check    # Cek kesiapan lingkungan saja tanpa menyalakan server

ROOT_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")/.." && pwd)"
cd "$ROOT_DIR"

CHECK_ONLY=0
if [[ "${1:-}" == "--check" ]]; then
    CHECK_ONLY=1
fi

echo "=== SOSLINK Setup (Linux/macOS) ==="

# 1. Siapkan .env bila belum ada
if [[ ! -f .env ]]; then
    cp .env.example .env
    echo "[INFO] File .env baru dibuat dari .env.example."
    if [[ -t 0 ]]; then
        echo ""
        echo "Tempel DATABASE_URL Supabase Anda (tekan Enter untuk lewati dan edit manual nanti):"
        read -r -p "DATABASE_URL: " INPUT_URL || true
        if [[ -n "${INPUT_URL:-}" ]]; then
            # Pastikan sslmode=require ada
            if [[ "$INPUT_URL" == postgres* && "$INPUT_URL" != *"sslmode="* ]]; then
                if [[ "$INPUT_URL" == *"?"* ]]; then
                    INPUT_URL="${INPUT_URL}&sslmode=require"
                else
                    INPUT_URL="${INPUT_URL}?sslmode=require"
                fi
            fi
            cat > .env <<EOF
APP_ENV=local
DATABASE_URL=${INPUT_URL}
EOF
            echo "[OK] DATABASE_URL berhasil disimpan ke .env"
        else
            echo "[WARN] Silakan edit file .env dan isi DATABASE_URL Supabase Anda sebelum menjalankan aplikasi."
        fi
    else
        echo "[WARN] Edit file .env dan isi DATABASE_URL Supabase Anda."
    fi
fi

# 2. Cari binary PHP >= 8.2
PHP_BIN="${PHP_BIN:-$(command -v php || true)}"
if [[ -z "$PHP_BIN" ]]; then
    echo "[WARN] PHP belum terpasang di sistem ini."
    if command -v docker >/dev/null 2>&1; then
        echo "[INFO] Docker terdeteksi! Anda bisa menjalankan SOSLINK tanpa install PHP dengan:"
        echo "       docker compose up --build"
        if [[ "$CHECK_ONLY" -eq 0 ]]; then
            exec docker compose up --build
        fi
        exit 0
    fi
    echo "[FAIL] Pasang PHP 8.4 + php-pgsql (atau Docker), lalu jalankan ulang bash scripts/setup.sh."
    exit 1
fi

# 3. Jalankan doctor.php
"$PHP_BIN" scripts/doctor.php

if [[ "$CHECK_ONLY" -eq 1 ]]; then
    exit 0
fi

# 4. Jalankan server pengembangan lokal
PORT="${PORT:-8000}"
echo ""
echo "[OK] Menjalankan SOSLINK di http://127.0.0.1:${PORT} (tekan Ctrl+C untuk berhenti)"
exec "$PHP_BIN" -S "127.0.0.1:${PORT}" -t public
