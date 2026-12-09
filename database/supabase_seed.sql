-- SOSLINK — Data Awal PostgreSQL 15+ (Supabase)
-- Idempoten: aman dijalankan ulang setelah database/supabase_schema.sql.
-- CATATAN:
-- 1. Tidak ada laporan darurat operasional palsu di seed ini (baris demo ditandai is_demo = 1).
-- 2. Nomor 119, 113, 110, 134 adalah nomor darurat publik umum.
-- 3. Segera ubah password akun bawaan setelah aplikasi tayang di hosting publik.

INSERT INTO roles (id, name) VALUES
    (1, 'user'),
    (2, 'admin')
ON CONFLICT DO NOTHING;

INSERT INTO users (id, role_id, name, email, password_hash, phone, is_active, is_demo) VALUES
    (1, 2, 'Administrator SOSLINK', 'admin@soslink.local', '$2y$12$aATekUYcR1I5RgPEa0G4DO2/bOGr5jZ3RInX7.E7AjkMN.H6rZKoG', '022-000-0000', 1, 0),
    (2, 1, 'Akun Pengguna', 'user@soslink.local', '$2y$12$gt5j7BRhdUElXNp6cl/v4ui409jO19d06vff/RBrZCR3njjf4NoXS', '0812-0000-0000', 1, 0)
ON CONFLICT DO NOTHING;

-- Hierarki kategori layanan (Tree + Recursion)
INSERT INTO categories (id, parent_id, name, slug, icon, sort_order, is_active, is_demo) VALUES
    (1, NULL, 'Medis', 'medis', 'bi-heart-pulse', 1, 1, 0),
    (2, 1, 'Ambulans', 'ambulans', 'bi-ambulance', 1, 1, 0),
    (3, 1, 'Rumah Sakit', 'rumah-sakit', 'bi-hospital', 2, 1, 0),
    (4, 1, 'Puskesmas', 'puskesmas', 'bi-clipboard2-pulse', 3, 1, 0),
    (5, NULL, 'Kebakaran', 'kebakaran', 'bi-fire', 2, 1, 0),
    (6, 5, 'Pemadam Kebakaran', 'pemadam-kebakaran', 'bi-fire', 1, 1, 0),
    (7, NULL, 'Keamanan', 'keamanan', 'bi-shield-check', 3, 1, 0),
    (8, 7, 'Polisi', 'polisi', 'bi-shield', 1, 1, 0),
    (9, NULL, 'Bantuan Umum', 'bantuan-umum', 'bi-life-preserver', 4, 1, 0),
    (10, 9, 'Tempat Penampungan', 'tempat-penampungan', 'bi-house-door', 1, 1, 0),
    (11, 9, 'Logistik', 'logistik', 'bi-box-seam', 2, 1, 0)
ON CONFLICT DO NOTHING;

-- Hierarki wilayah operasional (Bandung & Surabaya)
INSERT INTO regions (id, parent_id, name, level, code, sort_order, is_demo) VALUES
    (1, NULL, 'Jawa Barat', 'provinsi', 'JB', 1, 0),
    (2, 1, 'Kota Bandung', 'kabupaten', 'JB-BDG', 1, 0),
    (3, 2, 'Coblong', 'kecamatan', 'JB-BDG-CBL', 1, 0),
    (4, 2, 'Cidadap', 'kecamatan', 'JB-BDG-CDP', 2, 0),
    (5, 2, 'Bandung Kulon', 'kecamatan', 'JB-BDG-BDK', 3, 0),
    (6, 3, 'DEMO - Coblong Selatan', 'kelurahan', 'DEMO-CBL-S', 1, 1),
    (7, 4, 'DEMO - Cidadap Timur', 'kelurahan', 'DEMO-CDP-T', 1, 1),
    (8, 5, 'DEMO - Bandung Kulon Barat', 'kelurahan', 'DEMO-BDK-B', 1, 1),
    (9, NULL, 'Jawa Timur', 'provinsi', 'JT', 2, 0),
    (10, 9, 'Surabaya', 'kabupaten', 'JT-SBY', 1, 0),
    (11, 10, 'Gayungan', 'kecamatan', 'JT-SBY-GYG', 1, 0),
    (12, 11, 'Ketintang', 'kelurahan', 'JT-SBY-KTG', 1, 0)
ON CONFLICT (id) DO NOTHING;

-- Lokasi contoh untuk pengujian peta & Graph (is_demo = 1 agar tidak tampil sebagai fasilitas resmi)
INSERT INTO locations (id, region_id, name, address, latitude, longitude, is_demo) VALUES
    (1, 3, 'RS Umum Pusat (contoh)', 'Jl. Contoh No. 1, Coblong', -6.9005000, 107.6105000, 1),
    (2, 3, 'Puskesmas Coblong (contoh)', 'Jl. Contoh No. 2, Coblong', -6.9052000, 107.6203000, 1),
    (3, 2, 'Pos Damkar Bandung (contoh)', 'Jl. Contoh No. 3, Bandung', -6.9150000, 107.6002000, 1),
    (4, 4, 'Tempat Penampungan Cidadap (contoh)', 'Jl. Contoh No. 4, Cidadap', -6.8901000, 107.5904000, 1),
    (5, 5, 'Pos Keamanan Bandung Kulon (contoh)', 'Jl. Contoh No. 5, Bandung Kulon', -6.9302000, 107.5801000, 1)
ON CONFLICT (id) DO NOTHING;

-- Sisi Graph dua arah
INSERT INTO graph_edges (from_location_id, to_location_id, distance_km, travel_minutes) VALUES
    (1, 2, 1.20, 5), (2, 1, 1.20, 5),
    (2, 3, 2.50, 9), (3, 2, 2.50, 9),
    (3, 4, 3.00, 11), (4, 3, 3.00, 11),
    (1, 4, 4.50, 15), (4, 1, 4.50, 15),
    (4, 5, 2.00, 8), (5, 4, 2.00, 8),
    (3, 5, 5.00, 18), (5, 3, 5.00, 18)
ON CONFLICT (from_location_id, to_location_id) DO NOTHING;

-- Layanan darurat resmi (publik) & baris contoh
INSERT INTO emergency_services
    (id, category_id, region_id, location_id, name, phone, description, address, is_official, is_active, is_demo, source_note)
VALUES
    (1, 2, 2, NULL, 'Ambulans', '119', 'Layanan ambulans publik. Hubungi langsung melalui tombol telepon.', 'Seluruh wilayah', 1, 1, 0, 'Nomor publik umum; bukan integrasi langsung dengan instansi.'),
    (2, 6, 2, NULL, 'Pemadam Kebakaran', '113', 'Layanan pemadam kebakaran publik.', 'Seluruh wilayah', 1, 1, 0, 'Nomor publik umum; bukan integrasi langsung dengan instansi.'),
    (3, 8, 2, NULL, 'Polisi', '110', 'Layanan keamanan publik.', 'Seluruh wilayah', 1, 1, 0, 'Nomor publik umum; bukan integrasi langsung dengan instansi.'),
    (4, 3, 3, 1, 'IGD RS Umum Pusat (contoh)', '(022) 000-0000', 'Data contoh untuk mendemonstrasikan pencarian rute.', 'Jl. Contoh No. 1, Coblong', 0, 1, 1, 'Data contoh/demonstrasi, bukan nomor resmi.'),
    (5, 4, 3, 2, 'Puskesmas Coblong (contoh)', '(022) 000-0001', 'Data contoh untuk daftar layanan.', 'Jl. Contoh No. 2, Coblong', 0, 1, 1, 'Data contoh/demonstrasi, bukan nomor resmi.'),
    (6, 10, 4, 4, 'Tempat Penampungan Cidadap (contoh)', '(022) 000-0002', 'Data contoh lokasi penampungan.', 'Jl. Contoh No. 4, Cidadap', 0, 1, 1, 'Data contoh/demonstrasi, bukan nomor resmi.')
ON CONFLICT (id) DO NOTHING;

-- Kontak darurat global (tampil bagi tamu tanpa login)
INSERT INTO emergency_contacts (id, user_id, category_id, name, phone, description, is_global, sort_order) VALUES
    (1, NULL, 2, 'Ambulans', '119', 'Nomor publik umum', 1, 1),
    (2, NULL, 6, 'Pemadam Kebakaran', '113', 'Nomor publik umum', 1, 2),
    (3, NULL, 8, 'Polisi', '110', 'Nomor publik umum', 1, 3),
    (4, NULL, 11, 'Layanan Bantuan Sosial', '134', 'Nomor publik umum', 1, 4)
ON CONFLICT (id) DO NOTHING;

-- Pengaturan aplikasi
INSERT INTO settings (setting_key, setting_value, setting_group) VALUES
    ('site_name', 'SOSLINK', 'umum'),
    ('slogan', 'Help Is Just One Tap Away.', 'umum'),
    ('contact_email', 'admin@soslink.local', 'umum'),
    ('map_lat', '-6.9175', 'peta'),
    ('map_lng', '107.6191', 'peta'),
    ('map_zoom', '12', 'peta'),
    ('per_page', '10', 'umum')
ON CONFLICT (setting_key) DO NOTHING;

-- Sinkronkan sequence terlebih dahulu setelah INSERT dengan ID eksplisit di atas,
-- agar INSERT otomatis (tanpa ID) untuk data simulasi di bawah tidak bentrok primary key.
SELECT setval(pg_get_serial_sequence('users', 'id'), COALESCE(MAX(id), 1), MAX(id) IS NOT NULL) FROM users;
SELECT setval(pg_get_serial_sequence('categories', 'id'), COALESCE(MAX(id), 1), MAX(id) IS NOT NULL) FROM categories;
SELECT setval(pg_get_serial_sequence('regions', 'id'), COALESCE(MAX(id), 1), MAX(id) IS NOT NULL) FROM regions;
SELECT setval(pg_get_serial_sequence('locations', 'id'), COALESCE(MAX(id), 1), MAX(id) IS NOT NULL) FROM locations;

-- ---------------------------------------------------------------------------
-- Data simulasi (seluruhnya is_demo = 1, terpisah dari halaman operasional)
-- ---------------------------------------------------------------------------
INSERT INTO categories (parent_id, name, slug, icon, sort_order, is_active, is_demo)
SELECT (SELECT id FROM categories WHERE slug = 'medis' LIMIT 1),
       'DEMO - Rumah Sakit', 'demo-rumah-sakit', 'bi-hospital', 4, 1, 1
WHERE NOT EXISTS (SELECT 1 FROM categories WHERE slug = 'demo-rumah-sakit')
ON CONFLICT DO NOTHING;

INSERT INTO categories (parent_id, name, slug, icon, sort_order, is_active, is_demo)
SELECT (SELECT id FROM categories WHERE slug = 'medis' LIMIT 1),
       'DEMO - Layanan Medis Darurat', 'demo-layanan-medis-darurat', 'bi-heart-pulse', 5, 1, 1
WHERE NOT EXISTS (SELECT 1 FROM categories WHERE slug = 'demo-layanan-medis-darurat')
ON CONFLICT DO NOTHING;

INSERT INTO categories (parent_id, name, slug, icon, sort_order, is_active, is_demo)
SELECT (SELECT id FROM categories WHERE slug = 'keamanan' LIMIT 1),
       'DEMO - Search and Rescue', 'demo-search-and-rescue', 'bi-search', 2, 1, 1
WHERE NOT EXISTS (SELECT 1 FROM categories WHERE slug = 'demo-search-and-rescue')
ON CONFLICT DO NOTHING;

INSERT INTO categories (parent_id, name, slug, icon, sort_order, is_active, is_demo)
SELECT (SELECT id FROM categories WHERE slug = 'bantuan-umum' LIMIT 1),
       'DEMO - Bantuan Sosial', 'demo-bantuan-sosial', 'bi-people', 3, 1, 1
WHERE NOT EXISTS (SELECT 1 FROM categories WHERE slug = 'demo-bantuan-sosial')
ON CONFLICT DO NOTHING;

INSERT INTO locations (region_id, name, address, latitude, longitude, is_demo)
SELECT (SELECT id FROM regions WHERE code = 'DEMO-CBL-S' LIMIT 1),
       'DEMO - RS Bantuan Coblong', 'Alamat simulasi - bukan alamat fasilitas nyata', -6.9021000, 107.6127000, 1
WHERE NOT EXISTS (SELECT 1 FROM locations WHERE name = 'DEMO - RS Bantuan Coblong');

INSERT INTO locations (region_id, name, address, latitude, longitude, is_demo)
SELECT (SELECT id FROM regions WHERE code = 'DEMO-CDP-T' LIMIT 1),
       'DEMO - Pos SAR Cidadap', 'Alamat simulasi - bukan alamat fasilitas nyata', -6.8887000, 107.5932000, 1
WHERE NOT EXISTS (SELECT 1 FROM locations WHERE name = 'DEMO - Pos SAR Cidadap');

INSERT INTO locations (region_id, name, address, latitude, longitude, is_demo)
SELECT (SELECT id FROM regions WHERE code = 'DEMO-BDK-B' LIMIT 1),
       'DEMO - Unit EMS Bandung Kulon', 'Alamat simulasi - bukan alamat fasilitas nyata', -6.9321000, 107.5840000, 1
WHERE NOT EXISTS (SELECT 1 FROM locations WHERE name = 'DEMO - Unit EMS Bandung Kulon');

INSERT INTO locations (region_id, name, address, latitude, longitude, is_demo)
SELECT (SELECT id FROM regions WHERE code = 'JB-BDG' LIMIT 1),
       'DEMO - Pusat Logistik Bandung', 'Alamat simulasi - bukan alamat fasilitas nyata', -6.9205000, 107.6050000, 1
WHERE NOT EXISTS (SELECT 1 FROM locations WHERE name = 'DEMO - Pusat Logistik Bandung');

INSERT INTO graph_edges (from_location_id, to_location_id, distance_km, travel_minutes)
SELECT a.id, b.id, 1.80, 7
FROM locations a, locations b
WHERE a.name = 'DEMO - RS Bantuan Coblong' AND b.name = 'DEMO - Pos SAR Cidadap'
ON CONFLICT (from_location_id, to_location_id) DO NOTHING;

INSERT INTO graph_edges (from_location_id, to_location_id, distance_km, travel_minutes)
SELECT b.id, a.id, 1.80, 7
FROM locations a, locations b
WHERE a.name = 'DEMO - RS Bantuan Coblong' AND b.name = 'DEMO - Pos SAR Cidadap'
ON CONFLICT (from_location_id, to_location_id) DO NOTHING;

INSERT INTO graph_edges (from_location_id, to_location_id, distance_km, travel_minutes)
SELECT a.id, c.id, 2.40, 10
FROM locations a, locations c
WHERE a.name = 'DEMO - RS Bantuan Coblong' AND c.name = 'DEMO - Unit EMS Bandung Kulon'
ON CONFLICT (from_location_id, to_location_id) DO NOTHING;

INSERT INTO graph_edges (from_location_id, to_location_id, distance_km, travel_minutes)
SELECT c.id, a.id, 2.40, 10
FROM locations a, locations c
WHERE a.name = 'DEMO - RS Bantuan Coblong' AND c.name = 'DEMO - Unit EMS Bandung Kulon'
ON CONFLICT (from_location_id, to_location_id) DO NOTHING;

INSERT INTO graph_edges (from_location_id, to_location_id, distance_km, travel_minutes)
SELECT d.id, b.id, 2.10, 9
FROM locations b, locations d
WHERE b.name = 'DEMO - Pos SAR Cidadap' AND d.name = 'DEMO - Pusat Logistik Bandung'
ON CONFLICT (from_location_id, to_location_id) DO NOTHING;

INSERT INTO graph_edges (from_location_id, to_location_id, distance_km, travel_minutes)
SELECT b.id, d.id, 2.10, 9
FROM locations b, locations d
WHERE b.name = 'DEMO - Pos SAR Cidadap' AND d.name = 'DEMO - Pusat Logistik Bandung'
ON CONFLICT (from_location_id, to_location_id) DO NOTHING;

INSERT INTO users (role_id, name, email, password_hash, phone, is_active, is_demo)
SELECT r.id, 'DEMO - Rina Saputra', 'rina.demo@soslink.local',
       '$2y$12$fQLhmmXbIuoiCWyRMsEnH.yQGwv16zjOxJ6qWCzTzZsQImP1RUw0q', '0812-0000-1001', 1, 1
FROM roles r WHERE r.name = 'user'
ON CONFLICT (email) DO NOTHING;

INSERT INTO users (role_id, name, email, password_hash, phone, is_active, is_demo)
SELECT r.id, 'DEMO - Arif Pratama', 'arif.demo@soslink.local',
       '$2y$12$fQLhmmXbIuoiCWyRMsEnH.yQGwv16zjOxJ6qWCzTzZsQImP1RUw0q', '0812-0000-1002', 1, 1
FROM roles r WHERE r.name = 'user'
ON CONFLICT (email) DO NOTHING;

INSERT INTO users (role_id, name, email, password_hash, phone, is_active, is_demo)
SELECT r.id, 'DEMO - Maya Kusuma', 'maya.demo@soslink.local',
       '$2y$12$fQLhmmXbIuoiCWyRMsEnH.yQGwv16zjOxJ6qWCzTzZsQImP1RUw0q', '0812-0000-1003', 1, 1
FROM roles r WHERE r.name = 'user'
ON CONFLICT (email) DO NOTHING;

-- Sinkronisasi seluruh sequence IDENTITY agar INSERT berikutnya tidak bentrok
SELECT setval(pg_get_serial_sequence('roles', 'id'), COALESCE(MAX(id), 1), MAX(id) IS NOT NULL) FROM roles;
SELECT setval(pg_get_serial_sequence('users', 'id'), COALESCE(MAX(id), 1), MAX(id) IS NOT NULL) FROM users;
SELECT setval(pg_get_serial_sequence('categories', 'id'), COALESCE(MAX(id), 1), MAX(id) IS NOT NULL) FROM categories;
SELECT setval(pg_get_serial_sequence('regions', 'id'), COALESCE(MAX(id), 1), MAX(id) IS NOT NULL) FROM regions;
SELECT setval(pg_get_serial_sequence('locations', 'id'), COALESCE(MAX(id), 1), MAX(id) IS NOT NULL) FROM locations;
SELECT setval(pg_get_serial_sequence('emergency_services', 'id'), COALESCE(MAX(id), 1), MAX(id) IS NOT NULL) FROM emergency_services;
SELECT setval(pg_get_serial_sequence('emergency_contacts', 'id'), COALESCE(MAX(id), 1), MAX(id) IS NOT NULL) FROM emergency_contacts;
SELECT setval(pg_get_serial_sequence('reports', 'id'), COALESCE(MAX(id), 1), MAX(id) IS NOT NULL) FROM reports;
SELECT setval(pg_get_serial_sequence('report_queue', 'id'), COALESCE(MAX(id), 1), MAX(id) IS NOT NULL) FROM report_queue;
SELECT setval(pg_get_serial_sequence('report_status_history', 'id'), COALESCE(MAX(id), 1), MAX(id) IS NOT NULL) FROM report_status_history;
SELECT setval(pg_get_serial_sequence('report_attachments', 'id'), COALESCE(MAX(id), 1), MAX(id) IS NOT NULL) FROM report_attachments;
SELECT setval(pg_get_serial_sequence('saved_places', 'id'), COALESCE(MAX(id), 1), MAX(id) IS NOT NULL) FROM saved_places;
SELECT setval(pg_get_serial_sequence('favorite_services', 'id'), COALESCE(MAX(id), 1), MAX(id) IS NOT NULL) FROM favorite_services;
SELECT setval(pg_get_serial_sequence('graph_edges', 'id'), COALESCE(MAX(id), 1), MAX(id) IS NOT NULL) FROM graph_edges;
SELECT setval(pg_get_serial_sequence('activity_logs', 'id'), COALESCE(MAX(id), 1), MAX(id) IS NOT NULL) FROM activity_logs;
SELECT setval(pg_get_serial_sequence('activity_snapshots', 'id'), COALESCE(MAX(id), 1), MAX(id) IS NOT NULL) FROM activity_snapshots;
SELECT setval(pg_get_serial_sequence('settings', 'id'), COALESCE(MAX(id), 1), MAX(id) IS NOT NULL) FROM settings;


-- ============================================================
-- Titik Lokasi & Jaringan Jalur Operasional Surabaya Selatan (idempotent)
-- ============================================================
INSERT INTO regions (id, parent_id, name, level, code, is_demo) VALUES
(9,  NULL, 'Jawa Timur', 'provinsi',  'ID-JI',       0),
(10, 9,    'Surabaya',   'kabupaten', 'ID-JI-SBY',   0),
(11, 10,   'Gayungan',   'kecamatan', 'ID-JI-SBY-GY',0),
(12, 11,   'Ketintang',  'kelurahan', 'ID-JI-SBY-KT',0),
(13, 10,   'Jambangan',  'kecamatan', 'ID-JI-SBY-JB',0),
(14, 13,   'Karah',      'kelurahan', 'ID-JI-SBY-KR',0)
ON CONFLICT (id) DO NOTHING;

SELECT setval(pg_get_serial_sequence('regions', 'id'), COALESCE(MAX(id), 1), MAX(id) IS NOT NULL) FROM regions;

INSERT INTO locations (id, region_id, name, address, latitude, longitude, is_demo) VALUES
(10, 10, 'RSI Surabaya Ahmad Yani',         'Jl. Ahmad Yani No. 2-4, Wonokromo, Surabaya',         -7.3061700, 112.7348900, 0),
(11, 10, 'RSPAL dr. Ramelan Surabaya',      'Jl. Gadung No. 1, Jagir, Wonokromo, Surabaya',        -7.3095910, 112.7384000, 0),
(12, 12, 'RS Bhayangkara Surabaya',         'Jl. Ahmad Yani No. 116, Ketintang, Gayungan, Surabaya',-7.3164000, 112.7327000, 0),
(13, 11, 'Polsek Gayungan Surabaya',        'Jl. Gayungsari VI No. 18, Gayungan, Surabaya',        -7.3235000, 112.7278000, 0),
(14, 11, 'Puskesmas Gayungan',              'Jl. Gayungsari Barat No. 124, Gayungan, Surabaya',    -7.3268000, 112.7225000, 0),
(15, 13, 'Pos Pemadam Kebakaran Jambangan', 'Kawasan Jambangan-Karah, Surabaya Selatan',           -7.3189000, 112.7192000, 0)
ON CONFLICT (id) DO NOTHING;

SELECT setval(pg_get_serial_sequence('locations', 'id'), COALESCE(MAX(id), 1), MAX(id) IS NOT NULL) FROM locations;

INSERT INTO graph_edges (from_location_id, to_location_id, distance_km, travel_minutes)
SELECT v.a, v.b, v.km, v.m
FROM (VALUES
    (10, 11, 0.85, 4), (11, 10, 0.85, 4),
    (10, 12, 1.35, 5), (12, 10, 1.35, 5),
    (11, 12, 1.15, 5), (12, 11, 1.15, 5),
    (12, 13, 1.10, 4), (13, 12, 1.10, 4),
    (13, 14, 0.80, 3), (14, 13, 0.80, 3),
    (14, 15, 1.05, 4), (15, 14, 1.05, 4),
    (15, 12, 1.75, 6), (12, 15, 1.75, 6),
    (15, 10, 2.45, 8), (10, 15, 2.45, 8),
    (10, 14, 3.80, 11),(14, 10, 3.80, 11)
) AS v(a, b, km, m)
WHERE NOT EXISTS (
    SELECT 1 FROM graph_edges g WHERE g.from_location_id = v.a AND g.to_location_id = v.b
);

INSERT INTO emergency_services (category_id, region_id, location_id, name, phone, description, address, is_official, is_active, is_demo, source_note)
SELECT v.c, v.r, v.l, v.n, v.p, v.d, v.a, 1, 1, 0, 'Titik fasilitas operasional Surabaya Selatan; verifikasi langsung ke instansi setempat.'
FROM (VALUES
    (3, 10, 10, 'RSI Surabaya Ahmad Yani',         '(031) 8284505', 'IGD 24 jam & layanan rumah sakit umum Surabaya Selatan.',          'Jl. Ahmad Yani No. 2-4, Wonokromo, Surabaya'),
    (3, 10, 11, 'RSPAL dr. Ramelan Surabaya',      '(031) 8438153', 'Rumah sakit rujukan utama & IGD gawat darurat 24 jam.',            'Jl. Gadung No. 1, Jagir, Wonokromo, Surabaya'),
    (3, 12, 12, 'RS Bhayangkara Surabaya',         '(031) 8292227', 'Rumah sakit kepolisian & layanan IGD kawasan Ketintang-Gayungan.', 'Jl. Ahmad Yani No. 116, Ketintang, Gayungan, Surabaya'),
    (8, 11, 13, 'Polsek Gayungan Surabaya',        '110',           'Pos layanan kepolisian & pengaduan keamanan wilayah Gayungan.',    'Jl. Gayungsari VI No. 18, Gayungan, Surabaya'),
    (4, 11, 14, 'Puskesmas Gayungan',              '119',           'Fasilitas kesehatan tingkat pertama & pertolongan medis warga.',   'Jl. Gayungsari Barat No. 124, Gayungan, Surabaya'),
    (6, 13, 15, 'Pos Pemadam Kebakaran Jambangan', '113',           'Unit respons cepat pemadaman kebakaran & penyelamatan.',           'Kawasan Jambangan-Karah, Surabaya Selatan')
) AS v(c, r, l, n, p, d, a)
WHERE NOT EXISTS (
    SELECT 1 FROM emergency_services s WHERE s.name = v.n AND s.is_demo = 0
);

SELECT setval(pg_get_serial_sequence('graph_edges', 'id'), COALESCE(MAX(id), 1), MAX(id) IS NOT NULL) FROM graph_edges;
SELECT setval(pg_get_serial_sequence('emergency_services', 'id'), COALESCE(MAX(id), 1), MAX(id) IS NOT NULL) FROM emergency_services;
