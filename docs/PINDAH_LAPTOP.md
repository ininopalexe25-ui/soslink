# Panduan Melanjutkan Proyek SOSLINK di Laptop Lain

Proyek ini sudah terhubung penuh ke **GitHub + Supabase + Vercel**, sehingga dapat langsung dilanjutkan dari laptop mana pun (**Linux, Windows, atau macOS**).

---

## 1. Ambil Proyek dari GitHub (Lakukan 1x di Laptop Baru)

Buka terminal / PowerShell / VSCodium / VS Code, lalu jalankan:

```bash
git clone https://github.com/ininopalexe25-ui/soslink.git
cd soslink
```

> **Jangan** memindahkan proyek lewat copy-paste flashdisk, karena salinan manual tidak terhubung ke GitHub untuk auto-deploy Vercel.

---

## 2. Jalankan Aplikasi di Laptop Baru (Pilih Salah Satu Cara)

### Cara A — Otomatis (Linux / macOS)
```bash
bash scripts/setup.sh
```
Skrip ini akan otomatis:
- Membuat `.env` dari `.env.example` dan meminta Anda menempel `DATABASE_URL` Supabase (cukup 1x).
- Memeriksa versi PHP, ekstensi `pdo_pgsql`, firewall port `6543`, dan koneksi database lewat `scripts/doctor.php`.
- Menjalankan server lokal di `http://127.0.0.1:8000` (atau otomatis memakai Docker jika PHP belum terpasang tetapi Docker ada).

### Cara B — Otomatis (Windows PowerShell)
```powershell
powershell -ExecutionPolicy Bypass -File scripts\setup.ps1
```
Jika muncul pesan `pdo_pgsql` belum aktif di XAMPP/PHP Windows:
1. Buka file `php.ini` (mis. `C:\xampp\php\php.ini` atau `C:\php\php.ini`).
2. Hapus tanda `;` di depan baris `extension=pdo_pgsql` dan `extension=pgsql`, lalu simpan.
3. Jalankan ulang perintah di atas.

### Cara C — Tanpa Install PHP Sama Sekali (Pakai Docker)
Jika laptop baru sudah terpasang **Docker Desktop**:
1. Salin `.env.example` menjadi `.env` lalu isi `DATABASE_URL` Supabase Anda.
2. Jalankan:
   ```bash
   docker compose up --build
   ```
3. Buka **`http://127.0.0.1:8000`**.

> **Catatan Wi-Fi Kampus / Kantor:** Gunakan port **`:5432/`** (Session Pooler) di file `.env` lokal agar tidak diblokir firewall. Jika tidak sengaja menempel port `:6543/`, SOSLINK juga memiliki fallback otomatis ke `:5432/`.

---

## 3. Pasang Ulang 3 Skill AI Global (Opsional, Linux/macOS)

Aturan proyek sudah tersimpan di [AGENTS.md](../AGENTS.md). Jika ingin memasang ulang plugin global (`superpowers`, `ponytail`, `taste-skill`) pada Antigravity CLI (`agy`) di laptop baru, jalankan 1 perintah:

```bash
bash scripts/install-skills.sh
```

---

## 4. Alur Kerja Rutin agar Tidak Bentrok Antar-Laptop

Setiap kali pindah atau bergantian mengedit di 2 laptop:

1. **Sebelum mulai mengedit** (ambil perubahan terbaru dari GitHub):
   ```bash
   git pull
   ```
2. **Edit kode** lalu uji di `http://127.0.0.1:8000` (atau cek lewat `php scripts/doctor.php`).
3. **Kirim perubahan ke GitHub** (Vercel otomatis memperbarui `https://soslink-eta.vercel.app` dalam ±1 menit):
   ```bash
   git add .
   git commit -m "Jelaskan perubahan yang dibuat"
   git push
   ```

---

## 5. Yang Memang TIDAK BISA Diotomatiskan (Demi Keamanan)

Ada **2 hal** yang sengaja tidak disimpan di dalam repository GitHub agar akun dan database Anda tetap aman:

1. **Login GitHub / SSH Key di laptop baru** — harus login 1x di laptop baru (via Git Credential Manager / VS Code / VSCodium, atau buat SSH key baru lalu tambahkan ke GitHub Settings -> SSH Keys) agar diizinkan melakukan `git push`.
2. **Password Database di file `.env`** — file `.env` tidak boleh di-upload ke GitHub. Cukup buat `.env` 1x di laptop baru saat menjalankan `setup.sh` / `setup.ps1` (ambil Connection String dari Supabase Dashboard -> **Connect -> Session pooler -> URI**).
