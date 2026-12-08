# SOSLINK

Platform web informasi dan pelaporan bantuan darurat berbasis **PHP Native 8.4 + Supabase (PostgreSQL 15+)** *(tetap kompatibel dengan MySQL/MariaDB lokal)*, dibangun dengan tiga peran: **Guest**, **User**, dan **Admin**.

> **Help Is Just One Tap Away.**

🌐 **Live Production (Vercel):** `https://soslink-eta.vercel.app`

---

## Mulai Cepat (Linux / Windows / macOS)

### 1. Ambil dari GitHub
```bash
git clone https://github.com/ininopalexe25-ui/soslink.git
cd soslink
```

### 2. Jalankan (otomatis cek PHP, `.env`, dan koneksi Supabase)
- **Linux / macOS:**
  ```bash
  bash scripts/setup.sh
  ```
- **Windows (PowerShell):**
  ```powershell
  powershell -ExecutionPolicy Bypass -File scripts\setup.ps1
  ```
- **Tanpa install PHP (Docker):**
  ```bash
  cp .env.example .env   # isi DATABASE_URL Supabase
  docker compose up --build
  ```

Buka **http://127.0.0.1:8000**

---

## Panduan Terkait
- **Pindah atau lanjutkan proyek di laptop lain:** [`docs/PINDAH_LAPTOP.md`](docs/PINDAH_LAPTOP.md)
- **Migrasi Supabase & panduan hosting:** [`docs/DEPLOY_SUPABASE.md`](docs/DEPLOY_SUPABASE.md)
- **Rancangan sistem & struktur data:** [`docs/RANCANGAN_SOSLINK.md`](docs/RANCANGAN_SOSLINK.md)
- **Aturan pengembangan & desain:** [`AGENTS.md`](AGENTS.md)

---

## Akun Uji Awal
- **User:** `user@soslink.local` / `user123`
- **Admin:** masuk lewat `?route=login/admin` dengan password `admin123` *(segera ubah setelah dipakai publik)*

---

## Enam Struktur Data

| Struktur | Digunakan untuk |
|---|---|
| Stack | Riwayat aktivitas & undo admin |
| Queue | Antrean laporan berprioritas + FIFO |
| LinkedList | Kontak darurat global + pribadi |
| Recursion | Traversal kategori & wilayah |
| Tree | Hierarki kategori & wilayah |
| Graph | Rute terpendek Dijkstra / BFS |

---

## Pengujian Cepat
```bash
# Cek kesiapan lingkungan & koneksi Supabase/MariaDB
php scripts/doctor.php

# Uji integrasi 6 struktur data dengan database aktif
php tests/data_structures/service_integration_test.php

# Cek integritas encoding UTF-8 di seluruh tabel
php tests/check_encoding.php
```

## Catatan
- Nomor darurat publik (`119`, `113`, `110`, `134`) ditampilkan sebagai informasi statis, **bukan integrasi resmi dengan instansi**.
- Data berpenanda `DEMO` (`is_demo = 1`) terpisah dari data operasional.
