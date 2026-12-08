-- SOSLINK - data awal untuk demonstrasi.
-- CATATAN PENTING:
-- 1. Tidak ada data laporan darurat palsu di seed ini. Tabel reports sengaja kosong.
-- 2. Nomor 119, 113, 110, 134 adalah nomor publik umum yang ditampilkan sebagai informasi statis.
-- 3. Tidak ada integrasi API dengan instansi darurat resmi.
-- 4. Lokasi dengan phone "(022) 000-xxxx" adalah data CONTOH, is_official = 0.

USE soslink;

INSERT INTO roles (id, name) VALUES
    (1, 'user'),
    (2, 'admin');

INSERT INTO users (id, role_id, name, email, password_hash, phone, is_active) VALUES
    (1, 2, 'Administrator SOSLINK', 'admin@soslink.local', '$2y$12$aATekUYcR1I5RgPEa0G4DO2/bOGr5jZ3RInX7.E7AjkMN.H6rZKoG', '022-000-0000', 1),
    (2, 1, 'Akun Pengguna', 'user@soslink.local', '$2y$12$gt5j7BRhdUElXNp6cl/v4ui409jO19d06vff/RBrZCR3njjf4NoXS', '0812-0000-0000', 1);

-- Hierarki kategori layanan (Tree + Recursion)
INSERT INTO categories (id, parent_id, name, slug, icon, sort_order) VALUES
    (1, NULL, 'Medis', 'medis', 'bi-heart-pulse', 1),
    (2, 1, 'Ambulans', 'ambulans', 'bi-ambulance', 1),
    (3, 1, 'Rumah Sakit', 'rumah-sakit', 'bi-hospital', 2),
    (4, 1, 'Puskesmas', 'puskesmas', 'bi-clipboard2-pulse', 3),
    (5, NULL, 'Kebakaran', 'kebakaran', 'bi-fire', 2),
    (6, 5, 'Pemadam Kebakaran', 'pemadam-kebakaran', 'bi-fire', 1),
    (7, NULL, 'Keamanan', 'keamanan', 'bi-shield-check', 3),
    (8, 7, 'Polisi', 'polisi', 'bi-shield', 1),
    (9, NULL, 'Bantuan Umum', 'bantuan-umum', 'bi-life-preserver', 4),
    (10, 9, 'Tempat Penampungan', 'tempat-penampungan', 'bi-house-door', 1),
    (11, 9, 'Logistik', 'logistik', 'bi-box-seam', 2);

-- Hierarki wilayah (Tree + Recursion)
INSERT INTO regions (id, parent_id, name, level, code, sort_order) VALUES
    (1, NULL, 'Jawa Barat', 'provinsi', 'JB', 1),
    (2, 1, 'Kota Bandung', 'kabupaten', 'JB-BDG', 1),
    (3, 2, 'Coblong', 'kecamatan', 'JB-BDG-CBL', 1),
    (4, 2, 'Cidadap', 'kecamatan', 'JB-BDG-CDP', 2),
    (5, 2, 'Bandung Kulon', 'kecamatan', 'JB-BDG-BDK', 3);

-- Lokasi contoh untuk peta dan Graph. Bukan data fasilitas resmi.
INSERT INTO locations (id, region_id, name, address, latitude, longitude) VALUES
    (1, 3, 'RS Umum Pusat (contoh)', 'Jl. Contoh No. 1, Coblong', -6.9005000, 107.6105000),
    (2, 3, 'Puskesmas Coblong (contoh)', 'Jl. Contoh No. 2, Coblong', -6.9052000, 107.6203000),
    (3, 2, 'Pos Damkar Bandung (contoh)', 'Jl. Contoh No. 3, Bandung', -6.9150000, 107.6002000),
    (4, 4, 'Tempat Penampungan Cidadap (contoh)', 'Jl. Contoh No. 4, Cidadap', -6.8901000, 107.5904000),
    (5, 5, 'Pos Keamanan Bandung Kulon (contoh)', 'Jl. Contoh No. 5, Bandung Kulon', -6.9302000, 107.5801000);

-- Sisi Graph (dua arah agar Dijkstra simetris)
INSERT INTO graph_edges (from_location_id, to_location_id, distance_km, travel_minutes) VALUES
    (1, 2, 1.20, 5), (2, 1, 1.20, 5),
    (2, 3, 2.50, 9), (3, 2, 2.50, 9),
    (3, 4, 3.00, 11), (4, 3, 3.00, 11),
    (1, 4, 4.50, 15), (4, 1, 4.50, 15),
    (4, 5, 2.00, 8), (5, 4, 2.00, 8),
    (3, 5, 5.00, 18), (5, 3, 5.00, 18);

-- Layanan darurat: tiga nomor publik. Baris contoh ditandai sebagai data simulasi.
INSERT INTO emergency_services (id, category_id, region_id, location_id, name, phone, description, address, is_official, is_active, source_note) VALUES
    (1, 2, 2, NULL, 'Ambulans', '119', 'Layanan ambulans publik. Hubungi langsung melalui tombol telepon.', 'Seluruh wilayah', 1, 1, 'Nomor publik umum; bukan integrasi langsung dengan instansi.'),
    (2, 6, 2, NULL, 'Pemadam Kebakaran', '113', 'Layanan pemadam kebakaran publik.', 'Seluruh wilayah', 1, 1, 'Nomor publik umum; bukan integrasi langsung dengan instansi.'),
    (3, 8, 2, NULL, 'Polisi', '110', 'Layanan keamanan publik.', 'Seluruh wilayah', 1, 1, 'Nomor publik umum; bukan integrasi langsung dengan instansi.'),
    (4, 3, 3, 1, 'IGD RS Umum Pusat (contoh)', '(022) 000-0000', 'Data contoh untuk mendemonstrasikan pencarian rute.', 'Jl. Contoh No. 1, Coblong', 0, 1, 'Data contuhan/demonstrasi, bukan nomor resmi.'),
    (5, 4, 3, 2, 'Puskesmas Coblong (contoh)', '(022) 000-0001', 'Data contoh untuk daftar layanan.', 'Jl. Contoh No. 2, Coblong', 0, 1, 'Data contoh/demonstrasi, bukan nomor resmi.'),
    (6, 10, 4, 4, 'Tempat Penampungan Cidadap (contoh)', '(022) 000-0002', 'Data contoh lokasi penampungan.', 'Jl. Contoh No. 4, Cidadap', 0, 1, 'Data contoh/demonstrasi, bukan nomor resmi.');

-- Lokasi dan layanan contoh tidak dianggap data fasilitas operasional.
UPDATE locations SET is_demo = 1 WHERE name LIKE '%(contoh)%';
UPDATE emergency_services SET is_demo = 1 WHERE name LIKE '%(contoh)%';

-- Kontak darurat global: tetap bisa dilihat Guest tanpa login.
INSERT INTO emergency_contacts (id, user_id, category_id, name, phone, description, is_global, sort_order) VALUES
    (1, NULL, 2, 'Ambulans', '119', 'Nomor publik umum', 1, 1),
    (2, NULL, 6, 'Pemadam Kebakaran', '113', 'Nomor publik umum', 1, 2),
    (3, NULL, 8, 'Polisi', '110', 'Nomor publik umum', 1, 3),
    (4, NULL, 11, 'Layanan Bantuan Sosial', '134', 'Nomor publik umum', 1, 4);

-- Pengaturan aplikasi
INSERT INTO settings (setting_key, setting_value, setting_group) VALUES
    ('site_name', 'SOSLINK', 'umum'),
    ('slogan', 'Help Is Just One Tap Away.', 'umum'),
    ('contact_email', 'admin@soslink.local', 'umum'),
    ('map_lat', '-6.9175', 'peta'),
    ('map_lng', '107.6191', 'peta'),
    ('map_zoom', '12', 'peta'),
    ('per_page', '10', 'umum');
