# RANCANGAN APLIKASI SOSLINK

**Versi:** 1.0 — Tahap Perancangan  
**Status:** Menunggu persetujuan untuk mulai implementasi  
**Lokasi proyek:** `C:\Users\Hp\SOSLINK`  
**Slogan:** *Help Is Just One Tap Away.*

---

## 0. Cara Membaca Dokumen Ini

Dokumen ini ditujukan untuk mahasiswa, sehingga setiap keputusan dijelaskan alasannya, bukan hanya hasil akhirnya.

Tanda yang dipakai:

| Tanda | Arti |
|---|---|
| **[W]** | **Wajib** — harus ada di target akhir 3 minggu |
| **[T]** | **Bisa ditunda** — boleh dikerjakan jika waktu masih tersisa |

Enam struktur data yang diminta (`Stack`, `Queue`, `LinkedList`, `Recursion`, `Tree`, `Graph`) **semua bersifat [W]**, karena ini adalah syarat akademik proyek. Yang boleh ditunda hanyalah fitur lanjutan di sekitarnya, misalnya optimasi rute dengan lalu lintas atau ekspor laporan ke PDF.

---

## 1. Arsitektur Aplikasi Secara Keseluruhan

### 1.1 Gambaran alur request

```text
Browser
   │
   ▼
public/index.php  (front controller — satu pintu masuk)
   │
   ▼
Router  →  Middleware (session, role, CSRF)
   │
   ▼
Controller  →  Service  →  Model  →  Database (MySQL/MariaDB)
   │             │
   │             └── DataStructures (Stack, Queue, LinkedList, Tree, Graph)
   ▼
View (layout + partial + halaman)
   │
   ▼
HTML + CSS + JavaScript (Bootstrap 5, GSAP, Leaflet, Chart.js)
   │
   ▼
Browser
```

### 1.2 Penjelasan lapisan

| Lapisan | Tugas | Alasan |
|---|---|---|
| **Front controller** | Semua request masuk lewat satu file `public/index.php` | Memudahkan routing, middleware, dan penanganan error tanpa mengubah Apache |
| **Router** | Mencocokkan `?route=...` ke controller tertentu | PHP Native tidak punya router bawaan; ini pengganti sederhana |
| **Middleware** | Cek login, cek role, cek token CSRF | Keamanan minimum tanpa framework |
| **Controller** | Menerima request, memanggil service, memilih view | Memisahkan logika HTTP dari logika bisnis |
| **Service** | Logika bisnis + pemakaian struktur data | Struktur data tidak boleh “tercantum” di view |
| **Model** | Query database lewat PDO prepared statement | Satu tempat untuk aturan akses data |
| **DataStructures** | Kelas murni untuk Stack, Queue, dll. | Bisa diuji terpisah dari database |
| **View** | Tampilan: layout, partial, halaman | Memudahkan konsistensi UI antar role |

### 1.3 Keputusan teknis dan alasannya

| Keputusan | Alasan |
|---|---|
| PHP Native 8.4 tanpa framework | Sesuai ketentuan; tidak perlu Composer; lebih transparan untuk mahasiswa |
| Routing berbasis `?route=home` **[W]** | Berjalan di PHP built-in server tanpa `.htaccess` / Apache diubah |
| Clean URL `/home` **[T]** | Butuh router khusus; baru dikerjakan jika waktu cukup |
| Library lewat CDN | Tidak menginstal software; cukup tag `<link>`/`<script>` |
| Bootstrap 5 + CSS variabel sendiri | Responsif cepat, tapi warna identitas tetap terkontrol |
| PDO + prepared statement | Mencegah SQL injection |
| `password_hash()` / `password_verify()` | Standar PHP modern untuk password |
| Session file bawaan PHP | Tidak perlu tabel `sessions`, lebih sederhana |
| Adjacency list (`parent_id`) untuk hierarki | Mudah dibaca, mudah direkursi, cocok untuk Tree |
| Struktur data disimpan juga di database | Operasi bisa diuji ulang setelah server restart |
| Data nomor darurat **statis** | Sesuai ketentuan: tidak mengarang integrasi dengan instansi resmi |

### 1.4 Prinsip keamanan minimum **[W]**

- Semua input divalidasi dan dibersihkan sebelum dipakai.
- Semua output teks dilewatkan `htmlspecialchars()` untuk mencegah XSS.
- Form POST wajib punya token CSRF.
- Role dicek di middleware, bukan hanya disembunyikan di menu.
- Guest boleh melihat nomor darurat tanpa login — ini **disengaja**, bukan celah.

---

## 2. Rancangan Struktur Folder PHP

Berikut struktur yang direncanakan. Yang sudah ada saat ini hanya `config/php.ini`, `.git/`, dan dokumen ini.

```text
C:\Users\Hp\SOSLINK\
├─ config/
│  ├─ php.ini                 ✅ sudah ada (PHP 8.4 lokal)
│  ├─ app.php                 [W] konstanta, base URL, pagination
│  └─ database.php            [W] kredensial MySQL/MariaDB
├─ public/
│  ├─ index.php               [W] front controller
│  ├─ assets/
│  │  ├─ css/style.css        [W] desain sistem + override Bootstrap
│  │  ├─ js/app.js            [W] inisialisasi GSAP, Leaflet, Chart
│  │  └─ img/                 [W] logo, ilustrasi ringan
│  └─ uploads/                [T] lampiran laporan
├─ app/
│  ├─ Core/
│  │  ├─ Router.php           [W]
│  │  ├─ Database.php         [W] PDO singleton
│  │  ├─ Request.php          [W]
│  │  ├─ Response.php         [W]
│  │  ├─ Session.php          [W]
│  │  ├─ Auth.php             [W] login, role, middleware
│  │  ├─ Validator.php        [W]
│  │  ├─ Csrf.php             [W]
│  │  └─ Controller.php       [W] base controller
│  ├─ Controllers/
│  │  ├─ GuestController.php      [W]
│  │  ├─ AuthController.php       [W]
│  │  ├─ UserController.php       [W]
│  │  ├─ AdminController.php      [W]
│  │  ├─ ReportController.php     [W]
│  │  ├─ ServiceController.php    [W]
│  │  ├─ LocationController.php   [W]
│  │  └─ ApiController.php        [T] endpoint AJAX opsional
│  ├─ Models/
│  │  ├─ User.php, Role.php
│  │  ├─ Report.php, ReportQueue.php, ReportStatusHistory.php
│  │  ├─ EmergencyService.php, EmergencyContact.php
│  │  ├─ Category.php, Region.php, Location.php
│  │  ├─ SavedPlace.php, FavoriteService.php
│  │  ├─ ActivityLog.php, Setting.php
│  ├─ DataStructures/
│  │  ├─ Stack.php            [W]
│  │  ├─ Queue.php            [W]
│  │  ├─ Node.php             [W] dipakai LinkedList
│  │  ├─ LinkedList.php       [W]
│  │  ├─ TreeNode.php         [W]
│  │  ├─ Tree.php             [W]
│  │  └─ Graph.php            [W]
│  ├─ Services/
│  │  ├─ ReportQueueService.php   [W] enqueue/dequeue
│  │  ├─ ActivityLogService.php   [W] push/undo
│  │  ├─ ContactListService.php   [W] linked list
│  │  ├─ CategoryTreeService.php  [W] tree + recursion
│  │  ├─ RegionTreeService.php    [W] tree + recursion
│  │  └─ GraphPathService.php     [W] Dijkstra/BFS
│  ├─ Views/
│  │  ├─ layouts/main.php, admin.php
│  │  ├─ partials/navbar.php, footer.php, alert.php, toast.php,
│  │  │        modal.php, breadcrumb.php, pagination.php, empty_state.php
│  │  ├─ guest/home.php, services.php, map.php, report.php,
│  │  │       how_it_works.php, about.php, login.php, register.php
│  │  ├─ user/dashboard.php, reports.php, contacts.php,
│  │  │      saved_places.php, favorites.php, profile.php
│  │  └─ admin/overview.php, incoming.php, queue.php, reports.php,
│  │           services.php, locations.php, users.php,
│  │           activity.php, settings.php
│  └─ Helpers/
│     ├─ url.php, sanitize.php, flash.php
├─ database/
│  ├─ schema.sql              [W] dibuat saat implementasi, bukan sekarang
│  └─ seed.sql                [W] data contoh + nomor publik
├─ docs/
│  └─ RANCANGAN_SOSLINK.md    ✅ dokumen ini
├─ tests/
│  └─ data_structures/
│     ├─ stack_test.php       [W]
│     ├─ queue_test.php       [W]
│     ├─ linked_list_test.php [W]
│     ├─ tree_recursion_test.php [W]
│     └─ graph_test.php       [W]
└─ .git/                       ✅ repo lokal, branch main
```

**Alasan pemisahan:** dengan memisahkan `DataStructures/` dari `Services/`, dosen/penguji bisa menjalankan `tests/data_structures/*.php` secara CLI tanpa perlu menyentuh database.

---

## 3. Rancangan Database

### 3.1 Identitas dan akses

| Tabel | Kolom penting | PK | FK / Relasi | Catatan |
|---|---|---|---|---|
| `roles` | `id`, `name`, `created_at` | `id` | — | `name`: `user`, `admin`. Guest **tidak** disimpan di sini |
| `users` | `id`, `role_id`, `name`, `email`, `password_hash`, `phone`, `is_active`, `created_at`, `updated_at` | `id` | `role_id → roles.id` | `email` UNIQUE. Guest tidak punya row di sini |

### 3.2 Konten, kategori, dan wilayah

| Tabel | Kolom penting | PK | FK / Relasi | Catatan |
|---|---|---|---|---|
| `categories` | `id`, `parent_id`, `name`, `slug`, `icon`, `sort_order`, `is_active` | `id` | `parent_id → categories.id` (NULL = akar) | **Tree + Recursion**. Contoh: Medis → Ambulans, Rumah Sakit |
| `regions` | `id`, `parent_id`, `name`, `level`, `code`, `sort_order` | `id` | `parent_id → regions.id` (NULL = akar) | **Tree + Recursion**. Provinsi → Kabupaten → Kecamatan |
| `locations` | `id`, `region_id`, `name`, `address`, `latitude`, `longitude`, `created_at` | `id` | `region_id → regions.id` | Menjadi simpul **Graph** |
| `emergency_services` | `id`, `category_id`, `region_id`, `location_id`, `name`, `phone`, `description`, `address`, `is_official`, `is_active`, `source_note` | `id` | `category_id → categories.id`, `region_id → regions.id`, `location_id → locations.id` (boleh NULL) | `phone` disimpan sebagai teks. `source_note` berisi catatan “data publik”, **bukan integrasi live** |
| `emergency_contacts` | `id`, `user_id`, `category_id`, `name`, `phone`, `description`, `is_global`, `sort_order`, `created_at` | `id` | `user_id → users.id` (NULL = kontak global), `category_id → categories.id` | **LinkedList**. Kontak global tetap tampil untuk guest |
| `graph_edges` | `id`, `from_location_id`, `to_location_id`, `distance_km`, `travel_minutes` | `id` | `from/to → locations.id` | **Graph**. Disimpan dua arah agar pencarian simetris |

### 3.3 Laporan dan antrean

| Tabel | Kolom penting | PK | FK / Relasi | Catatan |
|---|---|---|---|---|
| `reports` | `id`, `code`, `user_id`, `category_id`, `region_id`, `location_id`, `title`, `description`, `severity`, `status`, `reporter_name`, `reporter_phone`, `latitude`, `longitude`, `address_text`, `created_at`, `updated_at`, `resolved_at` | `id` | `user_id → users.id` (NULL = guest), `category_id`, `region_id`, `location_id` | `code` UNIQUE, contoh `SOS-20261123-0001` |
| `report_queue` | `id`, `report_id`, `priority`, `enqueued_at`, `dequeued_at`, `status`, `admin_id` | `id` | `report_id → reports.id` UNIQUE, `admin_id → users.id` | **Queue**. Urutan: `priority ASC`, lalu `enqueued_at ASC` |
| `report_status_history` | `id`, `report_id`, `admin_id`, `from_status`, `to_status`, `note`, `created_at` | `id` | `report_id → reports.id`, `admin_id → users.id` | Jejak perubahan status |
| `report_attachments` | `id`, `report_id`, `file_path`, `file_type`, `created_at` | `id` | `report_id → reports.id` | **[T]** lampiran foto |

Nilai enum yang dipakai:

- `severity`: `low`, `medium`, `high`, `critical`
- `status`: `new`, `queued`, `in_progress`, `resolved`, `rejected`
- `report_queue.status`: `waiting`, `processing`, `done`

### 3.4 Aktivitas, undo, dan preferensi

| Tabel | Kolom penting | PK | FK / Relasi | Catatan |
|---|---|---|---|---|
| `saved_places` | `id`, `user_id`, `location_id`, `label`, `created_at` | `id` | `user_id → users.id`, `location_id → locations.id` | UNIQUE(`user_id`, `location_id`) |
| `favorite_services` | `id`, `user_id`, `emergency_service_id`, `created_at` | `id` | `user_id`, `emergency_service_id` | UNIQUE pasangan user–layanan |
| `activity_logs` | `id`, `admin_id`, `action`, `entity_type`, `entity_id`, `note`, `is_undone`, `created_at` | `id` | `admin_id → users.id` | **Stack** (riwayat) |
| `activity_snapshots` | `id`, `log_id`, `entity_type`, `entity_id`, `before_json`, `after_json`, `created_at` | `id` | `log_id → activity_logs.id` | Isi stack: snapshot sebelum/sesudah |

### 3.5 Sistem

| Tabel | Kolom penting | PK | Catatan |
|---|---|---|---|
| `settings` | `id`, `setting_key`, `setting_value`, `setting_group`, `updated_at` | `id` | Nama aplikasi, slogan, email konten, pusat peta, jumlah item per halaman |

### 3.6 Ringkasan relasi

```text
roles 1 ──── N users
users 1 ──── N reports            (boleh NULL untuk guest)
users 1 ──── N emergency_contacts (NULL = kontak global)
users 1 ──── N saved_places
users 1 ──── N favorite_services
users 1 ──── N activity_logs

categories 1 ──── N categories    (self-referencing / Tree)
categories 1 ──── N emergency_services
categories 1 ──── N reports

regions 1 ──── N regions          (self-referencing / Tree)
regions 1 ──── N locations
regions 1 ──── N emergency_services
regions 1 ──── N reports

locations 1 ──── N graph_edges (from)
locations 1 ──── N graph_edges (to)
locations 1 ──── N saved_places

reports 1 ──── 1 report_queue
reports 1 ──── N report_status_history
reports 1 ──── N report_attachments

activity_logs 1 ──── N activity_snapshots
```

**Catatan penting:** nomor darurat resmi ditampilkan sebagai **data publik statis** yang diverifikasi manual oleh admin. Tidak ada pemanggilan API ke instansi mana pun. Tombol nomor memakai `tel:` agar pengguna bisa langsung menelepon lewat perangkatnya.

---

## 4. Alur Guest, User, dan Admin

### 4.1 Matriks akses

| Fitur | Guest | User | Admin |
|---|---|---|---|
| Nomor darurat resmi | ✅ | ✅ | ✅ |
| Daftar layanan & peta | ✅ | ✅ | ✅ |
| Buat laporan | ✅ | ✅ | ✅ |
| Dashboard pribadi | ❌ | ✅ | ✅ |
| My Reports / Contacts / Saved / Favorites | ❌ | ✅ | ✅ |
| Halaman admin | ❌ | ❌ | ✅ |
| Kelola layanan, wilayah, user | ❌ | ❌ | ✅ |

### 4.2 Alur Guest **[W]**

1. Buka halaman utama → melihat slogan, tombol **Lapor Darurat** dan **Lihat Peta**, serta kartu nomor darurat.
2. Pilih **Emergency Services** → daftar layanan difilter memakai Tree kategori dan Tree wilayah.
3. Pilih **Nearby Map** → peta Leaflet/OpenStreetMap menampilkan marker layanan; tombol “Lokasi saya” meminta izin geolokasi browser (opsional).
4. Pilih **Emergency Report** → isi formulir (kategori, wilayah, tingkat keparahan, deskripsi, data pelapor opsional).
5. Submit → sistem membuat `reports`, lalu **enqueue** ke `report_queue`, dan menampilkan kode lacak.
6. Baca **How It Works** dan **About Us**.
7. Bisa login/register kapan saja, tanpa kehilangan akses nomor darurat.

**Alasan:** sesuai ketentuan, informasi darurat tidak boleh terhalang login.

### 4.3 Alur Registered User **[W]**

1. Login → session dibuat, role dicek (`user`).
2. Dashboard → ringkasan jumlah laporan, tempat tersimpan, layanan favorit, dan grafik Chart.js status laporan.
3. **My Reports** → lihat riwayat, filter status, lihat detail berdasarkan kode.
4. **Emergency Contacts** → daftar global + kontak pribadi diolah memakai LinkedList; bisa tambah/hapus/urutkan.
5. **Saved Places** → simpan lokasi dari peta, tampil sebagai daftar + marker.
6. **Favorite Services** → tandai layanan favorit untuk akses cepat.
7. **Profile & Settings** → ubah nama, telepon, dan password.

### 4.4 Alur Admin **[W]**

1. Login dengan role `admin`; middleware menolak akses jika bukan admin.
2. **Overview** → Chart.js: laporan per hari, distribusi status, panjang antrean.
3. **Incoming Reports** → melihat laporan baru secara read-only untuk triase.
4. **Report Queue** → tombol **Ambil Berikutnya** memanggil `dequeue()`; laporan berubah jadi `in_progress`.
5. **Report Management** → ubah status, tetapkan admin, tolak laporan; setiap perubahan menjadi Stack snapshot.
6. **Activity History** → daftar aksi terbaru (LIFO) + tombol **Undo** yang memanggil `pop()` dan mengembalikan `before_json`.
7. **Emergency Services Management** → CRUD layanan dan nomor publik.
8. **Location Management** → CRUD wilayah (Tree), lokasi, dan sisi Graph.
9. **User Management** → ubah role, aktif/nonaktifkan akun.
10. **Settings** → ubah nama aplikasi, slogan, pusat peta, pagination.

Perbedaan **Incoming** dan **Queue**: Incoming adalah tampilan triase (melihat semua yang masuk), sedangkan Queue adalah ruang kerja operasional yang benar-benar menjalankan operasi antrean.

---

## 5. Implementasi Nyata Enam Struktur Data dan Cara Mengujinya

| Struktur | Implementasi nyata di aplikasi | Cara menguji | Prioritas |
|---|---|---|---|
| **Stack** | Riwayat aktivitas admin + undo. `push()` saat admin mengubah data; `pop()` saat Undo. Snapshot disimpan di `activity_logs` + `activity_snapshots` | Uji CLI push/pop; uji integrasi: ubah nama layanan → Undo → nama kembali | **[W]** |
| **Queue** | Antrean laporan. `enqueue()` saat laporan dibuat; `dequeue()` saat admin klik “Ambil Berikutnya” | Uji urutan prioritas + FIFO; uji integrasi submit 3 laporan lalu ambil berurutan | **[W]** |
| **LinkedList** | Daftar kontak darurat dan daftar layanan dinamis. Node berisi `id`, `value`, `next` | Uji append/remove/find/toArray; uji daftar gabungan global + pribadi | **[W]** |
| **Recursion** | Traversal hierarki `categories` dan `regions`: breadcrumb, selector bertingkat, hitung subtree | Uji cetak pohon berindentasi; uji `getDescendants()` dengan contoh 3 level | **[W]** |
| **Tree** | Struktur `parent_id` → `TreeNode.children` untuk kategori dan wilayah | Uji rebuild dari baris datar; cek children & depth | **[W]** |
| **Graph** | Simpul = `locations`, sisi = `graph_edges`; Dijkstra untuk jarak terpendek, BFS untuk jumlah titik minimal | Uji segitiga A-B-C; hasil Dijkstra harus A→B→C (8), bukan A→C (10) | **[W]** |

### 5.1 Stack — detail

- Method: `push`, `pop`, `peek`, `isEmpty`, `count`.
- Setiap aksi admin mencatat `before_json` dan `after_json`.
- Undo mengambil stack teratas, menerapkan `before_json`, lalu menandai log `is_undone = 1`.
- Tampilan Activity History memakai urutan terbalik (terbaru di atas) untuk mencerminkan LIFO.

**Uji 1 (CLI, tanpa database):** push `A`, `B`, `C`; `pop()` harus `C`; `count()` harus `2`.

**Uji 2 (integrasi, dalam transaction yang di-rollback):** ubah nama layanan “Ambulans 119” menjadi “Ambulans 118”, jalankan undo, lalu cek nama kembali ke “Ambulans 119”.

### 5.2 Queue — detail

- Method: `enqueue`, `dequeue`, `peek`, `isEmpty`, `count`.
- Prioritas turunan dari `severity`: `critical = 1`, `high = 2`, `medium = 3`, `low = 4`.
- Urutan ambil: `priority ASC`, lalu `enqueued_at ASC` (FIFO untuk prioritas sama).

**Uji:** enqueue `R1(prio 3)`, `R2(prio 1)`, `R3(prio 2)`; dequeue berturut-turut harus `R2`, `R3`, `R1`. Tambah `R4(prio 2)` setelah `R3` → `R3` tetap sebelum `R4`.

### 5.3 LinkedList — detail

- `Node` menyimpan data + pointer `next`.
- `LinkedList` menyimpan `head`, method: `prepend`, `append`, `removeById`, `find`, `toArray`.
- Dipakai untuk menggabungkan kontak global (`user_id NULL`) dan kontak user tanpa `array_splice`.

**Uji:** append `A`, `B`, `C`; remove `B`; `toArray()` → `[A, C]`; prepend `D` → `[D, A, C]`; `find('C')` benar.

### 5.4 Recursion — detail

- Fungsi: `getDescendants($parentId, &$visited)` dan `render($nodes, $parentId, $depth)`.
- `visited` mencegah perulangan tak hingga jika data referensi orang tua tidak konsisten.

**Uji:** pohon `Jawa Barat → Bandung → Coblong`. `getDescendants(Jawa Barat)` menghasilkan 3 keturunan (atau 4 jika termasuk diri sendiri — harus didefinisikan konsisten). Cetakan berindentasi harus menunjukkan level yang benar.

### 5.5 Tree — detail

- Database menyimpan baris datar dengan `parent_id`.
- `Tree::build($rows)` mengubah baris menjadi `TreeNode` bersarang.
- Dipakai di sidebar kategori, selector wilayah, dan breadcrumb.

**Uji:** dari 6 baris contoh, `children('Bandung')` = `['Coblong', 'Cimahi']`; `depth('Coblong')` = 2.

**Perbedaan dengan Recursion:** Tree adalah **struktur datanya**, Recursion adalah **cara menjelajahinya**. Keduanya saling melengkapi dan sengaja dibuat sebagai dua item terpisah.

### 5.6 Graph — detail

- Graph dibangun dari `locations` + `graph_edges` sebagai adjacency list.
- Dijkstra memakai `SplPriorityQueue` (bawaan PHP) untuk jarak terpendek.
- BFS dipakai untuk “jalur dengan titik paling sedikit”.
- Hasil path dikirim ke Leaflet sebagai `polyline`.

**Uji:** simpul `A, B, C`; sisi `A-B = 5`, `B-C = 3`, `A-C = 10`. Dijkstra `A→C` harus `A-B-C` dengan total `8`. BFS `A→C` harus `A-C` (1 lompatan) — ini contoh bagus untuk menjelaskan beda jarak vs jumlah titik.

**Fitur lanjutan [T]:** bobot lalu lintas, larangan jalan, dan multi-kriteria belum dikerjakan.

---

## 6. Daftar Halaman dan Komponen Antarmuka

### 6.1 Halaman

| Role | Halaman | Route | Status | Komponen utama |
|---|---|---|---|---|
| Guest | Home | `?route=home` | **[W]** | Hero, CTA, kartu nomor darurat, GSAP halus |
| Guest | Emergency Services | `?route=services` | **[W]** | Tree filter, ServiceCard, tombol `tel:` |
| Guest | Nearby Map | `?route=map` | **[W]** | Leaflet, marker, geolokasi, RoutePanel |
| Guest | Emergency Report | `?route=report` | **[W]** | ReportForm, validasi, kode lacak |
| Guest | How It Works | `?route=how` | **[W]** | Stepper, ikon |
| Guest | About Us | `?route=about` | **[W]** | Profil singkat, disclaimer data publik |
| Guest | Login / Register | `?route=login` / `register` | **[W]** | Form, CSRF, validation |
| Guest | Lacak laporan | `?route=track` | **[T]** | Input kode, StatusStepper |
| User | Dashboard | `?route=user/dashboard` | **[W]** | StatCard, ChartPanel |
| User | My Reports | `?route=user/reports` | **[W]** | DataTable, filter status |
| User | Emergency Contacts | `?route=user/contacts` | **[W]** | ContactList (LinkedList), modal tambah |
| User | Saved Places | `?route=user/saved` | **[W]** | Daftar + peta mini |
| User | Favorite Services | `?route=user/favorites` | **[W]** | ServiceCard, quick dial |
| User | Profile & Settings | `?route=user/profile` | **[W]** | Form profil & password |
| Admin | Overview | `?route=admin/overview` | **[W]** | ChartPanel, StatCard |
| Admin | Incoming Reports | `?route=admin/incoming` | **[W]** | DataTable triase |
| Admin | Report Queue | `?route=admin/queue` | **[W]** | QueueCard, tombol “Ambil Berikutnya” |
| Admin | Report Management | `?route=admin/reports` | **[W]** | DataTable, ubah status, undo |
| Admin | Services Management | `?route=admin/services` | **[W]** | CRUD + Tree kategori |
| Admin | Location Management | `?route=admin/locations` | **[W]** | Tree wilayah + editor graph |
| Admin | User Management | `?route=admin/users` | **[W]** | DataTable, role toggle |
| Admin | Activity History | `?route=admin/activity` | **[W]** | Stack view + UndoButton |
| Admin | Settings | `?route=admin/settings` | **[W]** | Form key-value sederhana |

### 6.2 Komponen UI umum **[W]**

Navbar role-aware, Footer dengan nomor darurat, Alert/Toast, Modal konfirmasi, Breadcrumb, Pagination, EmptyState, Badge status, FormField + error text, DataTable, StatusStepper, EmergencyNumberCard, ServiceCard, MapPanel, ChartPanel, QueueCard, UndoButton, TreeSelector, RoutePanel.

### 6.3 Sistem desain

| Elemen | Nilai |
|---|---|
| Merah identitas | `#B93840` |
| Navy | `#24364B` |
| Putih | `#FFFFFF` |
| Abu-abu terang | `#F5F6F7` |
| Font | **Inter** (Google Fonts CDN) |
| Bootstrap | 5 (CDN) |
| Animasi | GSAP (CDN), hanya `fade` + `translate` kecil |
| Peta | Leaflet + OpenStreetMap (CDN) |
| Grafik | Chart.js (CDN) |

**Aturan animasi:** durasi singkat (±0.3–0.6 detik), tidak berkedip, tidak menghalangi tombol, dan tetap hormati `prefers-reduced-motion`.

**Responsif:** breakpoint Bootstrap (`sm`, `md`, `lg`, `xl`). Navbar collapse di mobile, tabel admin bisa digulir horizontal, peta tinggi fleksibel.

---

## 7. Urutan Pengerjaan Realistis — 3 Minggu

Anggapan: 15 hari kerja efektif.

| Minggu | Hari | Fokus | Deliverable | Status |
|---|---|---|---|---|
| **1** | 1 | Finalisasi rancangan, commit awal, struktur folder | Repo `main` rapi, `schema.sql` + `seed.sql` disiapkan | **[W]** |
| 1 | 2 | Core: Router, Database/PDO, Session, Auth, CSRF, Validator, layout dasar | Front controller + design system berjalan | **[W]** |
| 1 | 3–4 | Halaman Guest: Home (GSAP), Services, Map (Leaflet), Report, How, About, Login/Register | Guest bisa pakai aplikasi tanpa login | **[W]** |
| 1 | 5 | Stack + Queue + LinkedList + uji CLI | 3 test script hijau | **[W]** |
| **2** | 6–7 | Auth lengkap + dashboard User + Chart.js | Login/register, dashboard pribadi | **[W]** |
| 2 | 8–9 | My Reports, Contacts (LinkedList), Saved Places, Favorites, Profile | Semua fitur User berfungsi | **[W]** |
| 2 | 10 | Category/Region Tree + Recursion + uji | Selector wilayah bertingkat, test hijau | **[W]** |
| **3** | 11–12 | Admin guard, Overview, Incoming, Queue (dequeue) | Admin bisa mengambil laporan | **[W]** |
| 3 | 13 | Report Management + Activity History + Undo (Stack) | Tombol Undo bekerja | **[W]** |
| 3 | 14 | Services, Locations, Users, Settings + Graph/Dijkstra + Leaflet route | Test Graph hijau, peta menampilkan jalur | **[W]** |
| 3 | 15 | Responsive polish, aksesibilitas, uji ulang 6 struktur data, dokumentasi, commit akhir | Versi siap demo | **[W]** |

**Milestone penting:**

- Akhir Minggu 1 → Guest bisa lapor & lihat nomor darurat.
- Akhir Minggu 2 → User bisa mengelola data pribadi.
- Akhir Minggu 3 → Admin + enam struktur data terverifikasi.

**Yang bisa ditunda [T]:** clean URL, lampiran foto, lacak publik, endpoint AJAX, ekspor PDF, filter laporan lanjutan, animasi dekoratif tambahan.

---

## 8. Kesiapan Saat Ini dan Batasan

### Sudah siap

- Folder proyek `C:\Users\Hp\SOSLINK` aktif.
- `config/php.ini` lokal untuk PHP 8.4 dengan `mysqli` + `pdo_mysql` aktif.
- Git repository lokal dengan branch `main`.
- Dokumen rancangan ini.

### Belum dibuat (sesuai permintaan)

- Kode aplikasi.
- Database dan tabel.
- File CSS/JS/aset.
- Integrasi apa pun dengan instansi darurat.

### Komitmen batasan

- Tidak menginstal/menghapus software.
- Tidak mengubah Windows, Apache, XAMPP, atau konfigurasi global PHP.
- Tidak menjalankan atau mengubah database sebelum ada persetujuan terpisah.
- Semua file masa depan tetap di dalam `C:\Users\Hp\SOSLINK`.
- Nomor darurat resmi tetap dapat diakses guest.
- Tidak mengklaim kerja sama resmi dengan pihak mana pun.

---

## 9. Keputusan yang Diminta

Mohon persetujuan untuk memulai **Minggu 1 hari ke-1** sesuai urutan di atas. Jika ada bagian yang ingin diubah — misalnya penamaan tabel, prioritas halaman, atau cakupan fitur yang bisa ditunda — silakan beri tahu sebelum implementasi dimulai.
