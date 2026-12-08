# Menjalankan dan Menguji SOSLINK

Dokumen ini menjelaskan cara menjalankan SOSLINK di komputer Windows yang sudah digunakan untuk
pengembangan, tanpa mengubah konfigurasi global Windows, PHP, Apache, atau XAMPP.

---

## 1. Prasyarat

| Kebutuhan | Lokasi / Versi | Catatan |
|---|---|---|
| PHP | `C:\php\php.exe` (8.4.14) | Memakai `config/php.ini` milik proyek |
| MariaDB | `C:\xampp\mysql\bin\mysqld.exe` (10.1.37) | Hanya sebagai server database |
| MySQL client | `C:\xampp\mysql\bin\mysql.exe` | Untuk import schema & seed |
| Browser | Chrome / Edge / Firefox | Modern, sudah mendukung ES6 |

Ekstensi PHP yang dipakai: `pdo_mysql`, `mysqli`. Ekstensi `mbstring` **tidak diperlukan**
(validasi panjang teks memakai fallback UTF-8).

> **Penting:** Jangan gunakan PHP 5.6.40 bawaan XAMPP untuk menjalankan aplikasi ini.
> Apache XAMPP juga tidak dipakai; routing memakai query string sehingga kompatibel dengan
> PHP built-in server.

---

## 2. Menjalankan MariaDB

Jika port 3306 belum aktif, jalankan dari folder proyek:

```powershell
& 'C:\xampp\mysql\bin\mysqld.exe' --defaults-file='C:\xampp\mysql\bin\my.ini'
```

Cek koneksi:

```powershell
Test-NetConnection -ComputerName 127.0.0.1 -Port 3306
```

Import schema dan data awal:

```powershell
& 'C:\xampp\mysql\bin\mysql.exe' -u root -h 127.0.0.1 -P 3306 -e "SOURCE C:/Users/Hp/SOSLINK/database/schema.sql; SOURCE C:/Users/Hp/SOSLINK/database/seed.sql; SOURCE C:/Users/Hp/SOSLINK/database/demo_seed.sql;"
```

`demo_seed.sql` bersifat opsional dan **idempotent**: boleh dijalankan ulang kapan saja tanpa
membuat duplikat atau menghapus data lain. Seed dasar (`seed.sql`) tidak mengisi tabel `reports`;
laporan ilustrasi berpenanda `DEMO` hanya masuk lewat `demo_seed.sql`. Semua data DEMO ditandai
jelas sebagai contoh dan bukan data fasilitas/laporan resmi.

Jika database `soslink` sudah ada dan ingin di-reset, jalankan
`DROP DATABASE IF EXISTS soslink;` sebelum mengimpor schema.

Verifikasi:

```powershell
& 'C:\xampp\mysql\bin\mysql.exe' -u root -h 127.0.0.1 -P 3306 -e "SELECT COUNT(*) AS users FROM soslink.users; SELECT COUNT(*) AS reports FROM soslink.reports;"
```

Hasil yang diharapkan setelah `demo_seed.sql`: `users = 5`, `reports = 8`
(tanpa seed demo: `users = 2`, `reports = 0`).

---

## 3. Menjalankan aplikasi

Dari folder `C:\Users\Hp\SOSLINK`:

```powershell
& 'C:\php\php.exe' -c 'C:\Users\Hp\SOSLINK\config\php.ini' -S 127.0.0.1:8000 -t 'C:\Users\Hp\SOSLINK\public'
```

Buka di browser: **http://127.0.0.1:8000/index.php?route=home**

Halaman bisa diakses langsung lewat rute:

| Peran | Rute contoh |
|---|---|
| Guest | `home`, `services`, `map`, `report`, `report/track`, `how`, `about`, `login`, `register` |
| User | `user/dashboard`, `user/reports`, `user/contacts`, `user/saved`, `user/favorites`, `user/profile` |
| Admin | `admin/overview`, `admin/incoming`, `admin/queue`, `admin/reports`, `admin/services`, `admin/locations`, `admin/route`, `admin/users`, `admin/activity`, `admin/settings` |

### Akun demo

| Role | Halaman masuk | Email | Password |
|---|---|---|---|
| Admin | `login/admin` | ditentukan konfigurasi server (`admin_email`) | `admin123` |
| User | `login` | `user@soslink.local` | `user123` |
| User DEMO | `login` | `rina.demo@soslink.local`, `arif.demo@soslink.local`, `maya.demo@soslink.local` | `Demo123!` |

Form Admin hanya meminta password; email admin tidak ditampilkan di halaman login. Password
disimpan sebagai hash `password_hash()` dan diverifikasi di server dengan `password_verify()`.
Percobaan masuk dibatasi per sesi untuk mencegah percobaan berulang.

---

## 4. Pengujian

### 4.1 Uji unit struktur data (tanpa database)
```powershell
$php = 'C:\php\php.exe'
$ini = 'C:\Users\Hp\SOSLINK\config\php.ini'
Get-ChildItem 'C:\Users\Hp\SOSLINK\tests\data_structures' -Filter '*_test.php' | ForEach-Object {
    & $php -c $ini $_.FullName
}
```

File uji:
- `stack_test.php` — LIFO, push/pop/peek
- `queue_test.php` — prioritas + FIFO
- `linked_list_test.php` — append/prepend/remove/find
- `tree_recursion_test.php` — traversal rekursif & indentasi
- `graph_test.php` — Dijkstra & BFS
- `service_integration_test.php` — struktur data + database nyata

### 4.2 Uji integrasi HTTP (perlu server & database aktif)
```powershell
powershell.exe -NoProfile -ExecutionPolicy Bypass -File 'C:\Users\Hp\SOSLINK\tests\http_integration.ps1'
```

Skrip ini menguji alur lengkap:
1. User membuat laporan uji (berlabel jelas, bukan laporan nyata).
2. Admin login lewat form khusus Admin.
3. Laporan masuk antrean dengan urgensi **Tinggi**.
4. Admin mengambil laporan berikutnya → status **Diproses**.
5. Status diubah menjadi **Selesai**.
6. Admin membuat layanan uji lalu membatalkannya dengan **Undo** (Stack LIFO).
7. Data uji dibersihkan otomatis dan antrean demo dikembalikan.

Uji CRUD admin yang mencakup kategori, wilayah, lokasi, sisi Graph, role/status pengguna, dan
pengaturan:

```powershell
powershell.exe -NoProfile -ExecutionPolicy Bypass -File 'C:\Users\Hp\SOSLINK\tests\http_admin_crud.ps1'
```

Skrip ini membuat data berlabel `UJI`, memverifikasi setiap aksi, lalu mengembalikan data demo
ke kondisi semula.

Uji penerimaan akhir — login Admin/User, batas percobaan masuk, Register, Logout, data demo
beserta idempotensinya, CRUD, peta, dan ketiadaan istilah teknis di halaman operasional:

```powershell
powershell.exe -NoProfile -ExecutionPolicy Bypass -File 'C:\Users\Hp\SOSLINK\tests\http_final_acceptance.ps1'
```

Flag `-ExecutionPolicy Bypass` hanya berlaku untuk proses PowerShell tersebut dan
**tidak mengubah** kebijakan eksekusi sistem.

### 4.3 Uji manual singkat
- Buka `services`, filter kategori **Medis** → harus menampilkan Ambulans (119) + fasilitas DEMO.
- Buka `map`, pilih titik awal dan tujuan yang tersedia → klik "Tampilkan Rute" → jalur ditampilkan.
- Login sebagai user, tambah kontak pribadi di `user/contacts` → kontak muncul di daftar.
- Login sebagai admin, buka `admin/activity` → coba Undo pada aksi terakhir.

---

## 5. Pemetaan enam struktur data ke fitur

| Struktur | Implementasi | Fitur | Cara menguji |
|---|---|---|---|
| **Stack** | `app/DataStructures/Stack.php` | Riwayat aktivitas admin & Undo | `admin/activity` → tombol Undo |
| **Queue** | `app/DataStructures/Queue.php` | Antrean laporan berprioritas + FIFO | `admin/queue` → Ambil Berikutnya |
| **LinkedList** | `app/DataStructures/LinkedList.php` | Kontak global + kontak pribadi | `user/contacts` |
| **Recursion** | `Tree::render()`, `Category::descendants()` | Traversal kategori & wilayah | Filter `services`, `admin/services` |
| **Tree** | `app/DataStructures/Tree.php` | Hierarki kategori & wilayah | Dropdown bertingkat, `admin/locations` |
| **Graph** | `app/DataStructures/Graph.php` (Dijkstra + BFS) | Rute antar lokasi | `map`, `admin/route` |

---

## 6. Keamanan yang diterapkan

- **Prepared statements** untuk seluruh query yang memakai input pengguna.
- **Password hash** memakai `password_hash()` dan diverifikasi dengan `password_verify()`.
- **CSRF token** pada semua form POST; divalidasi dengan `hash_equals()`.
- **Session security**: `httponly`, `samesite=Lax`, regenerasi ID saat login.
- **Validasi input** terpusat di `App\Core\Validator`.
- **Authorization** berbasis role di `config/routes.php` + `App\Core\Router`.
- **Escaping output** memakai helper `e()` (`htmlspecialchars`).

---

## 7. Catatan penting tentang data

- Nomor **119, 113, 110, 134** ditampilkan sebagai **informasi publik umum**.
- **Tidak ada integrasi API** dengan instansi darurat resmi mana pun.
- Data dengan penanda **DEMO** (fasilitas, lokasi, wilayah, pengguna, dan laporan) hanya demonstrasi, bukan data resmi.
- `seed.sql` mengosongkan tabel `reports`; laporan ilustrasi hanya ditambahkan oleh `demo_seed.sql`.
- Aplikasi ini dibuat untuk keperluan pembelajaran; penjelasan struktur data hanya ada di dokumentasi ini dan uji, bukan di halaman operasional.

---

## 8. Struktur folder ringkas

```
SOSLINK/
├── app/
│   ├── bootstrap.php
│   ├── Core/            # Database, Router, Request, Response, Session, Csrf, Auth, Validator
│   ├── Controllers/     # Guest, Auth, Report, User, Admin
│   ├── DataStructures/  # Stack, Queue, Node, LinkedList, TreeNode, Tree, Graph
│   ├── Helpers/         # url(), asset(), e(), old(), flash_messages()
│   ├── Models/          # PDO models
│   ├── Services/        # Logic struktur data + business rules
│   └── Views/           # layouts, partials, guest/, user/, admin/
├── config/              # app.php, database.php, routes.php, php.ini
├── database/            # schema.sql, seed.sql
├── docs/                # RANCANGAN_SOSLINK.md, JALANKAN.md
├── public/              # index.php, assets/css, assets/js
└── tests/               # assert.php, data_structures/, http_integration.ps1
```

---

## 9. Troubleshooting

| Masalah | Solusi |
|---|---|
| `SQLSTATE[HY000] [2002]` | MariaDB belum jalan — jalankan perintah di bagian 2. |
| `404 Halaman tidak ditemukan` | Cek nama rute di URL, harus persis seperti di `config/routes.php`. |
| `405 Metode request tidak diizinkan` | Rute POST dibuka dengan GET (atau sebaliknya). |
| `Token keamanan tidak valid` | Form dibuka terlalu lama / cookie session hilang — muat ulang halaman. |
| Halaman peta kosong | Perlu internet untuk CDN Leaflet & tile OpenStreetMap. |
| `mb_strlen() undefined` | Tidak terjadi pada kode saat ini; Validator sudah memakai fallback. |
| Port 8000 dipakai | Ganti ke port lain, misal `127.0.0.1:8080`, lalu sesuaikan `base_url` di `config/app.php`. |

---

**Terakhir diperbarui:** 23 November 2026
