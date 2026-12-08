# Panduan Migrasi Database ke Supabase & Hosting SOSLINK

SOSLINK mendukung **Supabase (PostgreSQL 15+)** untuk hosting publik sekaligus tetap kompatibel dengan **MariaDB/MySQL lokal**.

---

## 1. Buat Proyek & Ambil Connection String di Supabase

1. Buka [supabase.com](https://supabase.com) lalu buat proyek baru (pilih region terdekat, misalnya **Singapore / ap-southeast-1**).
2. Setelah proyek aktif, klik tombol **Connect** di bagian atas dashboard Supabase.
3. Pilih tab **Connection String -> URI** lalu pilih **Transaction Pooler (port `6543`)** (disarankan untuk hosting seperti Render, Railway, atau Koyeb karena mendukung IPv4 penuh).
4. Salin URI-nya dan ganti `[YOUR-PASSWORD]` dengan password database proyek Anda. Contoh:
   ```text
   postgresql://postgres.abcdef123456:PasswordRahasia@aws-0-ap-southeast-1.pooler.supabase.com:6543/postgres?sslmode=require
   ```
   > Jika password mengandung karakter khusus seperti `@`, `#`, atau `/`, lakukan URL-encode (`@` -> `%40`, `#` -> `%23`, `/` -> `%2F`).

---

## 2. Buat Tabel & Data Awal di Supabase

Pilih salah satu dari dua cara berikut:

### Cara A — Langsung lewat Supabase SQL Editor (paling cepat)
1. Buka **SQL Editor** di dashboard Supabase.
2. Salin seluruh isi [supabase_schema.sql](../database/supabase_schema.sql) lalu klik **Run**.
3. Buat query baru, salin seluruh isi [supabase_seed.sql](../database/supabase_seed.sql) lalu klik **Run**.

### Cara B — Otomatis lewat CLI (termasuk menyalin laporan lokal)
1. Salin [.env.example](../.env.example) menjadi `.env` di root proyek `SOSLINK`.
2. Isi `DATABASE_URL` di `.env` dengan Connection String Supabase Anda.
3. Jalankan perintah berikut:
   ```bash
   # Hanya membuat tabel + data awal
   php database/migrate_to_supabase.php

   # Atau sekaligus menyalin laporan operasional dari MariaDB lokal ke Supabase
   php database/migrate_to_supabase.php --copy-local
   ```

---

## 3. Uji Lokal dengan Database Supabase

1. Pastikan `.env` sudah berisi `DATABASE_URL=...` dan `APP_ENV=local` (untuk pengembangan).
2. Jalankan server PHP:
   ```bash
   php -S 127.0.0.1:8000 -t public
   ```
3. Buka `http://127.0.0.1:8000`, coba login, buat laporan baru, cek halaman Lacak Status, dan uji panel Admin.

---

## 4. Deploy ke Hosting (Render / Railway / Koyeb)

Proyek ini sudah menyertakan [Dockerfile](../Dockerfile) (PHP 8.4 + Apache + `pdo_pgsql` + dukungan variabel `PORT` otomatis).

### Langkah umum (Render / Railway / Koyeb):
1. Push repositori `SOSLINK` ke GitHub (file `.env` otomatis diabaikan oleh [.gitignore](../.gitignore)).
2. Buat **New Web Service** dari repo GitHub tersebut, pilih runtime **Docker** (otomatis mendeteksi `Dockerfile`).
3. Tambahkan **Environment Variables** di dashboard hosting:
   - `APP_ENV` = `production`
   - `APP_BASE_URL` = `https://nama-layanan-anda.onrender.com` (sesuai domain hosting)
   - `DATABASE_URL` = Connection String **Transaction Pooler (port 6543)** dari Supabase
4. Klik **Deploy**. Setelah selesai, buka URL publik aplikasi Anda.

---

## 5. Daftar Periksa Keamanan Pasca-Deploy

- Login sebagai Admin (`admin@soslink.local`) dan segera ubah password bawaan dari menu profil/pengguna.
- Pastikan `APP_ENV=production` agar pesan error PHP tidak ditampilkan ke pengunjung.
- Jangan pernah mengunggah file `.env` atau menyalin password database ke dalam kode sumber.
