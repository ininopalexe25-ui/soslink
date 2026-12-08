-- SOSLINK - data demonstrasi (idempotent)
-- Jalankan setelah database/schema.sql dan database/seed.sql.
-- Semua baris bertanda DEMO adalah data simulasi, bukan laporan masyarakat,
-- bukan fasilitas resmi, dan bukan integrasi dengan instansi darurat.
-- File ini tidak menghapus atau menimpa data lain.

USE soslink;

SET @admin_id := (SELECT id FROM users WHERE email = 'admin@soslink.local' LIMIT 1);

-- Data demonstrasi ditandai, tetapi tidak dihapus dan tidak tampil di halaman operasional.
UPDATE categories SET is_demo = 1 WHERE name LIKE 'DEMO -%' OR slug LIKE 'demo-%';
UPDATE regions SET is_demo = 1 WHERE name LIKE 'DEMO -%' OR code LIKE 'DEMO-%';
UPDATE locations SET is_demo = 1 WHERE name LIKE 'DEMO -%' OR address LIKE 'Alamat simulasi%';
UPDATE emergency_services SET is_demo = 1
WHERE name LIKE 'DEMO -%' OR source_note LIKE 'DEMO:%' OR name LIKE '%(contoh)%';
UPDATE users SET name = 'Akun Pengguna' WHERE email = 'user@soslink.local' AND name LIKE '%Demo%';
UPDATE users SET is_demo = 1
WHERE name LIKE 'DEMO -%' OR email LIKE 'user@soslink.local' OR email LIKE '%.demo@soslink.local';
UPDATE activity_logs SET is_demo = 1 WHERE note LIKE '[DEMO]%';

-- ---------------------------------------------------------------------------
-- Kategori layanan tambahan
-- ---------------------------------------------------------------------------
INSERT INTO categories (parent_id, name, slug, icon, sort_order, is_active)
SELECT (SELECT id FROM categories WHERE slug = 'medis' LIMIT 1),
       'DEMO - Rumah Sakit', 'demo-rumah-sakit', 'bi-hospital', 4, 1
WHERE NOT EXISTS (SELECT 1 FROM categories WHERE slug = 'demo-rumah-sakit');

INSERT INTO categories (parent_id, name, slug, icon, sort_order, is_active)
SELECT (SELECT id FROM categories WHERE slug = 'medis' LIMIT 1),
       'DEMO - Layanan Medis Darurat', 'demo-layanan-medis-darurat', 'bi-heart-pulse', 5, 1
WHERE NOT EXISTS (SELECT 1 FROM categories WHERE slug = 'demo-layanan-medis-darurat');

INSERT INTO categories (parent_id, name, slug, icon, sort_order, is_active)
SELECT (SELECT id FROM categories WHERE slug = 'keamanan' LIMIT 1),
       'DEMO - Search and Rescue', 'demo-search-and-rescue', 'bi-search', 2, 1
WHERE NOT EXISTS (SELECT 1 FROM categories WHERE slug = 'demo-search-and-rescue');

INSERT INTO categories (parent_id, name, slug, icon, sort_order, is_active)
SELECT (SELECT id FROM categories WHERE slug = 'bantuan-umum' LIMIT 1),
       'DEMO - Bantuan Sosial', 'demo-bantuan-sosial', 'bi-people', 3, 1
WHERE NOT EXISTS (SELECT 1 FROM categories WHERE slug = 'demo-bantuan-sosial');

-- ---------------------------------------------------------------------------
-- Wilayah demonstrasi dengan hierarki provinsi > kota > kecamatan > kelurahan
-- ---------------------------------------------------------------------------
INSERT INTO regions (parent_id, name, level, code, sort_order)
SELECT (SELECT id FROM regions WHERE code = 'JB-BDG-CBL' LIMIT 1),
       'DEMO - Coblong Selatan', 'kelurahan', 'DEMO-CBL-S', 1
WHERE NOT EXISTS (SELECT 1 FROM regions WHERE code = 'DEMO-CBL-S');

INSERT INTO regions (parent_id, name, level, code, sort_order)
SELECT (SELECT id FROM regions WHERE code = 'JB-BDG-CDP' LIMIT 1),
       'DEMO - Cidadap Timur', 'kelurahan', 'DEMO-CDP-T', 1
WHERE NOT EXISTS (SELECT 1 FROM regions WHERE code = 'DEMO-CDP-T');

INSERT INTO regions (parent_id, name, level, code, sort_order)
SELECT (SELECT id FROM regions WHERE code = 'JB-BDG-BDK' LIMIT 1),
       'DEMO - Bandung Kulon Barat', 'kelurahan', 'DEMO-BDK-B', 1
WHERE NOT EXISTS (SELECT 1 FROM regions WHERE code = 'DEMO-BDK-B');

-- ---------------------------------------------------------------------------
-- Lokasi simulasi untuk peta
-- ---------------------------------------------------------------------------
INSERT INTO locations (region_id, name, address, latitude, longitude)
SELECT (SELECT id FROM regions WHERE code = 'DEMO-CBL-S' LIMIT 1),
       'DEMO - RS Bantuan Coblong', 'Alamat simulasi - bukan alamat fasilitas nyata', -6.9021000, 107.6127000
WHERE NOT EXISTS (SELECT 1 FROM locations WHERE name = 'DEMO - RS Bantuan Coblong');

INSERT INTO locations (region_id, name, address, latitude, longitude)
SELECT (SELECT id FROM regions WHERE code = 'DEMO-CDP-T' LIMIT 1),
       'DEMO - Pos SAR Cidadap', 'Alamat simulasi - bukan alamat fasilitas nyata', -6.8887000, 107.5932000
WHERE NOT EXISTS (SELECT 1 FROM locations WHERE name = 'DEMO - Pos SAR Cidadap');

INSERT INTO locations (region_id, name, address, latitude, longitude)
SELECT (SELECT id FROM regions WHERE code = 'DEMO-BDK-B' LIMIT 1),
       'DEMO - Unit EMS Bandung Kulon', 'Alamat simulasi - bukan alamat fasilitas nyata', -6.9321000, 107.5840000
WHERE NOT EXISTS (SELECT 1 FROM locations WHERE name = 'DEMO - Unit EMS Bandung Kulon');

INSERT INTO locations (region_id, name, address, latitude, longitude)
SELECT (SELECT id FROM regions WHERE code = 'JB-BDG' LIMIT 1),
       'DEMO - Pusat Logistik Bandung', 'Alamat simulasi - bukan alamat fasilitas nyata', -6.9205000, 107.6050000
WHERE NOT EXISTS (SELECT 1 FROM locations WHERE name = 'DEMO - Pusat Logistik Bandung');

-- Jalur rute dua arah antarlokasi simulasi
INSERT INTO graph_edges (from_location_id, to_location_id, distance_km, travel_minutes)
SELECT a.id, b.id, 1.80, 7
FROM locations a, locations b
WHERE a.name = 'DEMO - RS Bantuan Coblong' AND b.name = 'DEMO - Pos SAR Cidadap'
  AND NOT EXISTS (SELECT 1 FROM graph_edges g WHERE g.from_location_id = a.id AND g.to_location_id = b.id);

INSERT INTO graph_edges (from_location_id, to_location_id, distance_km, travel_minutes)
SELECT b.id, a.id, 1.80, 7
FROM locations a, locations b
WHERE a.name = 'DEMO - RS Bantuan Coblong' AND b.name = 'DEMO - Pos SAR Cidadap'
  AND NOT EXISTS (SELECT 1 FROM graph_edges g WHERE g.from_location_id = b.id AND g.to_location_id = a.id);

INSERT INTO graph_edges (from_location_id, to_location_id, distance_km, travel_minutes)
SELECT a.id, c.id, 2.40, 10
FROM locations a, locations c
WHERE a.name = 'DEMO - RS Bantuan Coblong' AND c.name = 'DEMO - Unit EMS Bandung Kulon'
  AND NOT EXISTS (SELECT 1 FROM graph_edges g WHERE g.from_location_id = a.id AND g.to_location_id = c.id);

INSERT INTO graph_edges (from_location_id, to_location_id, distance_km, travel_minutes)
SELECT c.id, a.id, 2.40, 10
FROM locations a, locations c
WHERE a.name = 'DEMO - RS Bantuan Coblong' AND c.name = 'DEMO - Unit EMS Bandung Kulon'
  AND NOT EXISTS (SELECT 1 FROM graph_edges g WHERE g.from_location_id = c.id AND g.to_location_id = a.id);

INSERT INTO graph_edges (from_location_id, to_location_id, distance_km, travel_minutes)
SELECT d.id, b.id, 2.10, 9
FROM locations b, locations d
WHERE b.name = 'DEMO - Pos SAR Cidadap' AND d.name = 'DEMO - Pusat Logistik Bandung'
  AND NOT EXISTS (SELECT 1 FROM graph_edges g WHERE g.from_location_id = d.id AND g.to_location_id = b.id);

INSERT INTO graph_edges (from_location_id, to_location_id, distance_km, travel_minutes)
SELECT b.id, d.id, 2.10, 9
FROM locations b, locations d
WHERE b.name = 'DEMO - Pos SAR Cidadap' AND d.name = 'DEMO - Pusat Logistik Bandung'
  AND NOT EXISTS (SELECT 1 FROM graph_edges g WHERE g.from_location_id = b.id AND g.to_location_id = d.id);

-- ---------------------------------------------------------------------------
-- Layanan darurat simulasi. Nomor publik dipakai hanya sebagai contoh umum.
-- ---------------------------------------------------------------------------
INSERT INTO emergency_services
    (category_id, region_id, location_id, name, phone, description, address, is_official, is_active, source_note)
SELECT c.id, r.id, l.id, 'DEMO - Ambulance', '119',
       'Contoh direktori ambulans. Nomor publik umum digunakan sebagai ilustrasi, bukan integrasi resmi.',
       'Alamat simulasi', 0, 1,
       'DEMO: nomor publik umum 119; bukan data fasilitas terverifikasi.'
FROM categories c, regions r, locations l
WHERE c.slug = 'demo-layanan-medis-darurat' AND r.code = 'JB-BDG'
  AND l.name = 'DEMO - RS Bantuan Coblong'
  AND NOT EXISTS (SELECT 1 FROM emergency_services s WHERE s.name = 'DEMO - Ambulance');

INSERT INTO emergency_services
    (category_id, region_id, location_id, name, phone, description, address, is_official, is_active, source_note)
SELECT c.id, r.id, l.id, 'DEMO - Hospital', '-',
       'Contoh entitas rumah sakit pada direktori. Tidak menyediakan nomor resmi.',
       'Alamat simulasi', 0, 1,
       'DEMO: data simulasi tanpa nomor resmi; bukan fasilitas terverifikasi.'
FROM categories c, regions r, locations l
WHERE c.slug = 'demo-rumah-sakit' AND r.code = 'DEMO-CBL-S'
  AND l.name = 'DEMO - RS Bantuan Coblong'
  AND NOT EXISTS (SELECT 1 FROM emergency_services s WHERE s.name = 'DEMO - Hospital');

INSERT INTO emergency_services
    (category_id, region_id, location_id, name, phone, description, address, is_official, is_active, source_note)
SELECT c.id, r.id, NULL, 'DEMO - Fire Department', '113',
       'Contoh direktori pemadam kebakaran. Nomor publik umum digunakan sebagai ilustrasi.',
       'Seluruh wilayah simulasi', 0, 1,
       'DEMO: nomor publik umum 113; bukan integrasi resmi.'
FROM categories c, regions r
WHERE c.slug = 'pemadam-kebakaran' AND r.code = 'JB-BDG'
  AND NOT EXISTS (SELECT 1 FROM emergency_services s WHERE s.name = 'DEMO - Fire Department');

INSERT INTO emergency_services
    (category_id, region_id, location_id, name, phone, description, address, is_official, is_active, source_note)
SELECT c.id, r.id, NULL, 'DEMO - Police', '110',
       'Contoh direktori kepolisian. Nomor publik umum digunakan sebagai ilustrasi.',
       'Seluruh wilayah simulasi', 0, 1,
       'DEMO: nomor publik umum 110; bukan integrasi resmi.'
FROM categories c, regions r
WHERE c.slug = 'polisi' AND r.code = 'JB-BDG'
  AND NOT EXISTS (SELECT 1 FROM emergency_services s WHERE s.name = 'DEMO - Police');

INSERT INTO emergency_services
    (category_id, region_id, location_id, name, phone, description, address, is_official, is_active, source_note)
SELECT c.id, r.id, l.id, 'DEMO - Search and Rescue', '-',
       'Contoh tim pencarian dan penyelamatan. Tidak menyediakan nomor resmi.',
       'Alamat simulasi', 0, 1,
       'DEMO: data simulasi tanpa nomor resmi; bukan instansi terverifikasi.'
FROM categories c, regions r, locations l
WHERE c.slug = 'demo-search-and-rescue' AND r.code = 'DEMO-CDP-T'
  AND l.name = 'DEMO - Pos SAR Cidadap'
  AND NOT EXISTS (SELECT 1 FROM emergency_services s WHERE s.name = 'DEMO - Search and Rescue');

INSERT INTO emergency_services
    (category_id, region_id, location_id, name, phone, description, address, is_official, is_active, source_note)
SELECT c.id, r.id, l.id, 'DEMO - Emergency Medical Services', '119',
       'Contoh layanan medis darurat. Nomor publik umum digunakan sebagai ilustrasi.',
       'Alamat simulasi', 0, 1,
       'DEMO: nomor publik umum 119; bukan integrasi resmi.'
FROM categories c, regions r, locations l
WHERE c.slug = 'demo-layanan-medis-darurat' AND r.code = 'DEMO-BDK-B'
  AND l.name = 'DEMO - Unit EMS Bandung Kulon'
  AND NOT EXISTS (SELECT 1 FROM emergency_services s WHERE s.name = 'DEMO - Emergency Medical Services');

-- ---------------------------------------------------------------------------
-- Akun user demonstrasi (development only)
-- Password DEMO: Demo123! - hash di bawah dibuat dengan password_hash().
-- ---------------------------------------------------------------------------
INSERT INTO users (role_id, name, email, password_hash, phone, is_active)
SELECT r.id, 'DEMO - Rina Saputra', 'rina.demo@soslink.local',
       '$2y$12$fQLhmmXbIuoiCWyRMsEnH.yQGwv16zjOxJ6qWCzTzZsQImP1RUw0q', '0812-0000-1001', 1
FROM roles r WHERE r.name = 'user'
  AND NOT EXISTS (SELECT 1 FROM users u WHERE u.email = 'rina.demo@soslink.local');

INSERT INTO users (role_id, name, email, password_hash, phone, is_active)
SELECT r.id, 'DEMO - Arif Pratama', 'arif.demo@soslink.local',
       '$2y$12$fQLhmmXbIuoiCWyRMsEnH.yQGwv16zjOxJ6qWCzTzZsQImP1RUw0q', '0812-0000-1002', 1
FROM roles r WHERE r.name = 'user'
  AND NOT EXISTS (SELECT 1 FROM users u WHERE u.email = 'arif.demo@soslink.local');

INSERT INTO users (role_id, name, email, password_hash, phone, is_active)
SELECT r.id, 'DEMO - Maya Kusuma', 'maya.demo@soslink.local',
       '$2y$12$fQLhmmXbIuoiCWyRMsEnH.yQGwv16zjOxJ6qWCzTzZsQImP1RUw0q', '0812-0000-1003', 1
FROM roles r WHERE r.name = 'user'
  AND NOT EXISTS (SELECT 1 FROM users u WHERE u.email = 'maya.demo@soslink.local');

-- ---------------------------------------------------------------------------
-- Laporan demonstrasi. Bukan laporan masyarakat sungguhan.
-- ---------------------------------------------------------------------------
INSERT INTO reports
    (code, user_id, category_id, region_id, location_id, title, description, severity, status, is_demo,
     reporter_name, reporter_phone, latitude, longitude, address_text, created_at, resolved_at)
SELECT 'DEMO-20261124-0001', u.id, c.id, rg.id, l.id,
       '[DEMO] Banjir ringan di Coblong',
       'DATA DEMONSTRASI - simulasi laporan banjir untuk menampilkan alur pelaporan.',
       'high', 'new', 1, 'Data DEMO', '0000', -6.9021000, 107.6127000,
       'Alamat simulasi - bukan lokasi nyata', '2026-11-24 07:15:00', NULL
FROM users u, categories c, regions rg, locations l
WHERE u.email = 'rina.demo@soslink.local' AND c.slug = 'bantuan-umum'
  AND rg.code = 'JB-BDG-CBL' AND l.name = 'DEMO - RS Bantuan Coblong'
  AND NOT EXISTS (SELECT 1 FROM reports rp WHERE rp.code = 'DEMO-20261124-0001');

INSERT INTO reports
    (code, user_id, category_id, region_id, location_id, title, description, severity, status, is_demo,
     reporter_name, reporter_phone, latitude, longitude, address_text, created_at, resolved_at)
SELECT 'DEMO-20261124-0002', u.id, c.id, rg.id, l.id,
       '[DEMO] Kebakaran bangunan di Cidadap',
       'DATA DEMONSTRASI - simulasi laporan kebakaran dengan prioritas tertinggi.',
       'critical', 'queued', 1, 'Data DEMO', '0000', -6.8887000, 107.5932000,
       'Alamat simulasi - bukan lokasi nyata', '2026-11-24 06:40:00', NULL
FROM users u, categories c, regions rg, locations l
WHERE u.email = 'arif.demo@soslink.local' AND c.slug = 'pemadam-kebakaran'
  AND rg.code = 'DEMO-CDP-T' AND l.name = 'DEMO - Pos SAR Cidadap'
  AND NOT EXISTS (SELECT 1 FROM reports rp WHERE rp.code = 'DEMO-20261124-0002');

INSERT INTO reports
    (code, user_id, category_id, region_id, location_id, title, description, severity, status, is_demo,
     reporter_name, reporter_phone, latitude, longitude, address_text, created_at, resolved_at)
SELECT 'DEMO-20261123-0003', u.id, c.id, rg.id, l.id,
       '[DEMO] Warga membutuhkan bantuan logistik',
       'DATA DEMONSTRASI - simulasi permintaan bantuan sosial.',
       'medium', 'queued', 1, 'Data DEMO', '0000', -6.8887000, 107.5932000,
       'Alamat simulasi - bukan lokasi nyata', '2026-11-23 21:10:00', NULL
FROM users u, categories c, regions rg, locations l
WHERE u.email = 'maya.demo@soslink.local' AND c.slug = 'demo-bantuan-sosial'
  AND rg.code = 'DEMO-CDP-T' AND l.name = 'DEMO - Pos SAR Cidadap'
  AND NOT EXISTS (SELECT 1 FROM reports rp WHERE rp.code = 'DEMO-20261123-0003');

INSERT INTO reports
    (code, user_id, category_id, region_id, location_id, title, description, severity, status, is_demo,
     reporter_name, reporter_phone, latitude, longitude, address_text, created_at, resolved_at)
SELECT 'DEMO-20261123-0004', u.id, c.id, rg.id, l.id,
       '[DEMO] Pasien membutuhkan ambulans',
       'DATA DEMONSTRASI - simulasi permintaan layanan medis darurat.',
       'high', 'in_progress', 1, 'Data DEMO', '0000', -6.9321000, 107.5840000,
       'Alamat simulasi - bukan lokasi nyata', '2026-11-23 18:25:00', NULL
FROM users u, categories c, regions rg, locations l
WHERE u.email = 'rina.demo@soslink.local' AND c.slug = 'demo-layanan-medis-darurat'
  AND rg.code = 'DEMO-BDK-B' AND l.name = 'DEMO - Unit EMS Bandung Kulon'
  AND NOT EXISTS (SELECT 1 FROM reports rp WHERE rp.code = 'DEMO-20261123-0004');

INSERT INTO reports
    (code, user_id, category_id, region_id, location_id, title, description, severity, status, is_demo,
     reporter_name, reporter_phone, latitude, longitude, address_text, created_at, resolved_at)
SELECT 'DEMO-20261122-0005', u.id, c.id, rg.id, NULL,
       '[DEMO] Pohon tumbang di jalan',
       'DATA DEMONSTRASI - simulasi laporan yang sudah selesai.',
       'low', 'resolved', 1, 'Data DEMO', '0000', NULL, NULL,
       'Alamat simulasi - bukan lokasi nyata', '2026-11-22 13:05:00', '2026-11-22 14:10:00'
FROM users u, categories c, regions rg
WHERE u.email = 'arif.demo@soslink.local' AND c.slug = 'bantuan-umum'
  AND rg.code = 'JB-BDG'
  AND NOT EXISTS (SELECT 1 FROM reports rp WHERE rp.code = 'DEMO-20261122-0005');

INSERT INTO reports
    (code, user_id, category_id, region_id, location_id, title, description, severity, status, is_demo,
     reporter_name, reporter_phone, latitude, longitude, address_text, created_at, resolved_at)
SELECT 'DEMO-20261121-0006', u.id, c.id, rg.id, l.id,
       '[DEMO] Pemeriksaan kesehatan darurat',
       'DATA DEMONSTRASI - simulasi laporan medis yang sudah selesai.',
       'medium', 'resolved', 1, 'Data DEMO', '0000', -6.9021000, 107.6127000,
       'Alamat simulasi - bukan lokasi nyata', '2026-11-21 09:30:00', '2026-11-21 10:45:00'
FROM users u, categories c, regions rg, locations l
WHERE u.email = 'maya.demo@soslink.local' AND c.slug = 'medis'
  AND rg.code = 'DEMO-CBL-S' AND l.name = 'DEMO - RS Bantuan Coblong'
  AND NOT EXISTS (SELECT 1 FROM reports rp WHERE rp.code = 'DEMO-20261121-0006');

INSERT INTO reports
    (code, user_id, category_id, region_id, location_id, title, description, severity, status, is_demo,
     reporter_name, reporter_phone, latitude, longitude, address_text, created_at, resolved_at)
SELECT 'DEMO-20261120-0007', u.id, c.id, rg.id, NULL,
       '[DEMO] Laporan duplikat',
       'DATA DEMONSTRASI - simulasi laporan yang ditolak karena duplikat.',
       'low', 'rejected', 1, 'Data DEMO', '0000', NULL, NULL,
       'Alamat simulasi - bukan lokasi nyata', '2026-11-20 16:45:00', '2026-11-20 17:00:00'
FROM users u, categories c, regions rg
WHERE u.email = 'rina.demo@soslink.local' AND c.slug = 'bantuan-umum'
  AND rg.code = 'JB-BDG'
  AND NOT EXISTS (SELECT 1 FROM reports rp WHERE rp.code = 'DEMO-20261120-0007');

INSERT INTO reports
    (code, user_id, category_id, region_id, location_id, title, description, severity, status, is_demo,
     reporter_name, reporter_phone, latitude, longitude, address_text, created_at, resolved_at)
SELECT 'DEMO-20261124-0008', u.id, c.id, rg.id, l.id,
       '[DEMO] Orang hilang di area simulasi',
       'DATA DEMONSTRASI - simulasi laporan pencarian dan penyelamatan.',
       'critical', 'new', 1, 'Data DEMO', '0000', -6.8887000, 107.5932000,
       'Alamat simulasi - bukan lokasi nyata', '2026-11-24 08:05:00', NULL
FROM users u, categories c, regions rg, locations l
WHERE u.email = 'arif.demo@soslink.local' AND c.slug = 'demo-search-and-rescue'
  AND rg.code = 'DEMO-CDP-T' AND l.name = 'DEMO - Pos SAR Cidadap'
  AND NOT EXISTS (SELECT 1 FROM reports rp WHERE rp.code = 'DEMO-20261124-0008');

-- ---------------------------------------------------------------------------
-- Laporan demonstrasi sengaja TIDAK dimasukkan ke antrean operasional.
-- Riwayat status tetap disimpan sebagai catatan demonstrasi, bukan laporan warga.
-- ---------------------------------------------------------------------------

-- ---------------------------------------------------------------------------
-- Riwayat status laporan demonstrasi
-- ---------------------------------------------------------------------------
INSERT INTO report_status_history (report_id, admin_id, from_status, to_status, note, created_at)
SELECT rp.id, @admin_id, 'new', 'queued', '[DEMO] Laporan masuk antrean', '2026-11-24 06:42:00'
FROM reports rp WHERE rp.code = 'DEMO-20261124-0002'
  AND NOT EXISTS (SELECT 1 FROM report_status_history h WHERE h.note = '[DEMO] Laporan masuk antrean' AND h.report_id = rp.id);

INSERT INTO report_status_history (report_id, admin_id, from_status, to_status, note, created_at)
SELECT rp.id, @admin_id, 'new', 'queued', '[DEMO] Laporan logistik masuk antrean', '2026-11-23 21:12:00'
FROM reports rp WHERE rp.code = 'DEMO-20261123-0003'
  AND NOT EXISTS (SELECT 1 FROM report_status_history h WHERE h.note = '[DEMO] Laporan logistik masuk antrean' AND h.report_id = rp.id);

INSERT INTO report_status_history (report_id, admin_id, from_status, to_status, note, created_at)
SELECT rp.id, @admin_id, 'new', 'queued', '[DEMO] Laporan SAR masuk antrean', '2026-11-24 08:07:00'
FROM reports rp WHERE rp.code = 'DEMO-20261124-0008'
  AND NOT EXISTS (SELECT 1 FROM report_status_history h WHERE h.note = '[DEMO] Laporan SAR masuk antrean' AND h.report_id = rp.id);

INSERT INTO report_status_history (report_id, admin_id, from_status, to_status, note, created_at)
SELECT rp.id, @admin_id, 'new', 'queued', '[DEMO] Laporan medis masuk antrean', '2026-11-23 18:27:00'
FROM reports rp WHERE rp.code = 'DEMO-20261123-0004'
  AND NOT EXISTS (SELECT 1 FROM report_status_history h WHERE h.note = '[DEMO] Laporan medis masuk antrean' AND h.report_id = rp.id);

INSERT INTO report_status_history (report_id, admin_id, from_status, to_status, note, created_at)
SELECT rp.id, @admin_id, 'queued', 'in_progress', '[DEMO] Laporan medis diambil admin', '2026-11-23 19:00:00'
FROM reports rp WHERE rp.code = 'DEMO-20261123-0004'
  AND NOT EXISTS (SELECT 1 FROM report_status_history h WHERE h.note = '[DEMO] Laporan medis diambil admin' AND h.report_id = rp.id);

INSERT INTO report_status_history (report_id, admin_id, from_status, to_status, note, created_at)
SELECT rp.id, @admin_id, 'queued', 'resolved', '[DEMO] Laporan pohon tumbang selesai', '2026-11-22 14:10:00'
FROM reports rp WHERE rp.code = 'DEMO-20261122-0005'
  AND NOT EXISTS (SELECT 1 FROM report_status_history h WHERE h.note = '[DEMO] Laporan pohon tumbang selesai' AND h.report_id = rp.id);

INSERT INTO report_status_history (report_id, admin_id, from_status, to_status, note, created_at)
SELECT rp.id, @admin_id, 'queued', 'resolved', '[DEMO] Laporan medis selesai', '2026-11-21 10:45:00'
FROM reports rp WHERE rp.code = 'DEMO-20261121-0006'
  AND NOT EXISTS (SELECT 1 FROM report_status_history h WHERE h.note = '[DEMO] Laporan medis selesai' AND h.report_id = rp.id);

INSERT INTO report_status_history (report_id, admin_id, from_status, to_status, note, created_at)
SELECT rp.id, @admin_id, 'new', 'rejected', '[DEMO] Laporan duplikat ditutup', '2026-11-20 17:00:00'
FROM reports rp WHERE rp.code = 'DEMO-20261120-0007'
  AND NOT EXISTS (SELECT 1 FROM report_status_history h WHERE h.note = '[DEMO] Laporan duplikat ditutup' AND h.report_id = rp.id);

-- ---------------------------------------------------------------------------
-- Riwayat aktivitas admin demonstrasi (tanpa snapshot, jadi tidak mengubah Undo)
-- ---------------------------------------------------------------------------
INSERT INTO activity_logs (admin_id, action, entity_type, entity_id, note, is_undone, created_at)
SELECT @admin_id, 'status', 'report', rp.id, CONCAT('[DEMO] Memproses laporan ', rp.code), 0, '2026-11-24 07:05:00'
FROM reports rp WHERE rp.code = 'DEMO-20261124-0002'
  AND NOT EXISTS (SELECT 1 FROM activity_logs a WHERE a.note = '[DEMO] Memproses laporan DEMO-20261124-0002');

INSERT INTO activity_logs (admin_id, action, entity_type, entity_id, note, is_undone, created_at)
SELECT @admin_id, 'status', 'report', rp.id, CONCAT('[DEMO] Menindaklanjuti laporan ', rp.code), 0, '2026-11-23 19:00:00'
FROM reports rp WHERE rp.code = 'DEMO-20261123-0004'
  AND NOT EXISTS (SELECT 1 FROM activity_logs a WHERE a.note = '[DEMO] Menindaklanjuti laporan DEMO-20261123-0004');

INSERT INTO activity_logs (admin_id, action, entity_type, entity_id, note, is_undone, created_at)
SELECT @admin_id, 'status', 'report', rp.id, CONCAT('[DEMO] Menyelesaikan laporan ', rp.code), 0, '2026-11-22 14:10:00'
FROM reports rp WHERE rp.code = 'DEMO-20261122-0005'
  AND NOT EXISTS (SELECT 1 FROM activity_logs a WHERE a.note = '[DEMO] Menyelesaikan laporan DEMO-20261122-0005');

INSERT INTO activity_logs (admin_id, action, entity_type, entity_id, note, is_undone, created_at)
SELECT @admin_id, 'create', 'emergency_service', s.id, CONCAT('[DEMO] Menambah layanan ', s.name), 0, '2026-11-24 07:20:00'
FROM emergency_services s WHERE s.name = 'DEMO - Ambulance'
  AND NOT EXISTS (SELECT 1 FROM activity_logs a WHERE a.note = '[DEMO] Menambah layanan DEMO - Ambulance');

INSERT INTO activity_logs (admin_id, action, entity_type, entity_id, note, is_undone, created_at)
SELECT @admin_id, 'update', 'setting', 0, '[DEMO] Memperbarui pengaturan tampilan peta', 0, '2026-11-23 08:15:00'
WHERE NOT EXISTS (SELECT 1 FROM activity_logs a WHERE a.note = '[DEMO] Memperbarui pengaturan tampilan peta');

-- ---------------------------------------------------------------------------
-- Data pribadi simulasi agar halaman User tidak kosong
-- ---------------------------------------------------------------------------
INSERT IGNORE INTO saved_places (user_id, location_id, label)
SELECT u.id, l.id, 'Rumah (DEMO)'
FROM users u, locations l
WHERE u.email = 'rina.demo@soslink.local' AND l.name = 'DEMO - RS Bantuan Coblong';

INSERT IGNORE INTO saved_places (user_id, location_id, label)
SELECT u.id, l.id, 'Kantor (DEMO)'
FROM users u, locations l
WHERE u.email = 'arif.demo@soslink.local' AND l.name = 'DEMO - Pusat Logistik Bandung';

INSERT IGNORE INTO favorite_services (user_id, emergency_service_id)
SELECT u.id, s.id
FROM users u, emergency_services s
WHERE u.email = 'rina.demo@soslink.local' AND s.name = 'DEMO - Ambulance';

INSERT IGNORE INTO favorite_services (user_id, emergency_service_id)
SELECT u.id, s.id
FROM users u, emergency_services s
WHERE u.email = 'arif.demo@soslink.local' AND s.name = 'DEMO - Police';

-- ---------------------------------------------------------------------------
-- Penandaan dijalankan ulang setelah semua INSERT di atas.
-- Baris demo tetap tersimpan, tetapi tidak tampil di halaman operasional.
-- ---------------------------------------------------------------------------
UPDATE categories SET is_demo = 1 WHERE name LIKE 'DEMO -%' OR slug LIKE 'demo-%';
UPDATE regions SET is_demo = 1 WHERE name LIKE 'DEMO -%' OR code LIKE 'DEMO-%';
UPDATE locations SET is_demo = 1
WHERE name LIKE 'DEMO -%' OR name LIKE '%(contoh)%' OR address LIKE 'Alamat simulasi%';
UPDATE emergency_services SET is_demo = 1
WHERE name LIKE 'DEMO -%' OR name LIKE '%(contoh)%' OR source_note LIKE 'DEMO:%';
UPDATE users SET name = 'Akun Pengguna' WHERE email = 'user@soslink.local' AND name LIKE '%Demo%';
UPDATE users SET is_demo = 1
WHERE name LIKE 'DEMO -%' OR email LIKE 'user@soslink.local' OR email LIKE '%.demo@soslink.local';
UPDATE activity_logs SET is_demo = 1 WHERE note LIKE '[DEMO]%';
