#!/usr/bin/env bash
set -euo pipefail

# Pasang ulang 3 skill AI global (superpowers, ponytail, taste-skill) di laptop baru.
# Penggunaan: bash scripts/install-skills.sh

if ! command -v agy >/dev/null 2>&1; then
    echo "[SKIP] CLI 'agy' tidak ditemukan di laptop ini. Pasang Antigravity CLI terlebih dahulu bila ingin memakai skill ini."
    exit 0
fi

if ! command -v git >/dev/null 2>&1; then
    echo "[FAIL] Git belum terpasang."
    exit 1
fi

TMP_DIR="$(mktemp -d)"
trap 'rm -rf "$TMP_DIR"' EXIT

declare -A REPOS=(
    ["superpowers"]="https://github.com/obra/superpowers.git"
    ["ponytail"]="https://github.com/DietrichGebert/ponytail.git"
    ["taste-skill"]="https://github.com/Leonxlnx/taste-skill.git"
)

for name in superpowers ponytail taste-skill; do
    url="${REPOS[$name]}"
    echo "=== Mengunduh & memasang skill: ${name} (${url}) ==="
    git clone --depth 1 "$url" "${TMP_DIR}/${name}"
    agy plugin install "${TMP_DIR}/${name}"
done

echo ""
echo "[OK] Seluruh skill terpasang. Daftar aktif:"
agy plugin list
