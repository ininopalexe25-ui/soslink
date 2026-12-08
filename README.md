# SOSLINK

Platform web informasi dan pelaporan bantuan darurat berbasis **PHP Native 8.4 + MySQL/MariaDB**,
dibangun sebagai proyek pembelajaran dengan tiga peran: **Guest**, **User**, dan **Admin**.

> **Help Is Just One Tap Away.**

## Mulai cepat

```powershell
# 1. Pastikan MariaDB berjalan
& 'C:\xampp\mysql\bin\mysqld.exe' --defaults-file='C:\xampp\mysql\bin\my.ini'

# 2. Import database (sekali)
& 'C:\xampp\mysql\bin\mysql.exe' -u root -h 127.0.0.1 -P 3306 -e "SOURCE C:/Users/Hp/SOSLINK/database/schema.sql; SOURCE C:/Users/Hp/SOSLINK/database/seed.sql; SOURCE C:/Users/Hp/SOSLINK/database/demo_seed.sql;"

# 3. Jalankan aplikasi dengan PHP 8.4
& 'C:\php\php.exe' -c 'C:\Users\Hp\SOSLINK\config\php.ini' -S 127.0.0.1:8000 -t 'C:\Users\Hp\SOSLINK\public'
```

Buka **http://127.0.0.1:8000/index.php?route=home**

Masuk sebagai **User** dengan email + password: `user@soslink.local` / `user123`.
Masuk sebagai **Admin** lewat `?route=login/admin` dengan password `admin123` saja
(identitas admin ditentukan konfigurasi server). `database/demo_seed.sql` adalah seed opsional
yang idempotent: dapat dijalankan ulang tanpa membuat duplikat. Data di dalamnya diberi penanda
`DEMO` dan hanya ilustrasi, bukan data resmi.

Panduan lengkap ada di [`docs/JALANKAN.md`](docs/JALANKAN.md), rancangan di
[`docs/RANCANGAN_SOSLINK.md`](docs/RANCANGAN_SOSLINK.md).

## Enam struktur data

| Struktur | Digunakan untuk |
|---|---|
| Stack | Riwayat aktivitas & undo admin |
| Queue | Antrean laporan berprioritas + FIFO |
| LinkedList | Kontak darurat global + pribadi |
| Recursion | Traversal kategori & wilayah |
| Tree | Hierarki kategori & wilayah |
| Graph | Rute terpendek Dijkstra / BFS |

## Pengujian

```powershell
# Uji struktur data
& 'C:\php\php.exe' -c 'C:\Users\Hp\SOSLINK\config\php.ini' 'C:\Users\Hp\SOSLINK\tests\data_structures\service_integration_test.php'

# Uji alur HTTP lengkap (Guest -> Admin)
powershell.exe -NoProfile -ExecutionPolicy Bypass -File 'C:\Users\Hp\SOSLINK\tests\http_integration.ps1'

# Uji CRUD admin (kategori, wilayah, lokasi, graph, user, settings)
powershell.exe -NoProfile -ExecutionPolicy Bypass -File 'C:\Users\Hp\SOSLINK\tests\http_admin_crud.ps1'

# Uji penerimaan akhir (login, register, logout, demo data, dan tampilan operasional)
powershell.exe -NoProfile -ExecutionPolicy Bypass -File 'C:\Users\Hp\SOSLINK\tests\http_final_acceptance.ps1'
```

## Catatan

- Nomor darurat yang ditampilkan adalah informasi publik umum, **bukan integrasi resmi**.
- Data berpenanda `DEMO` (fasilitas, lokasi, wilayah, pengguna, dan laporan) hanya untuk demonstrasi.
- `seed.sql` tidak mengisi laporan; laporan ilustrasi hanya masuk lewat `demo_seed.sql`.
- Dibuat untuk keperluan pembelajaran.
