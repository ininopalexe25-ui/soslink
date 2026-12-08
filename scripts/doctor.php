<?php
declare(strict_types=1);

/**
 * SOSLINK Environment Doctor (Lintas OS: Linux, Windows, macOS)
 * Penggunaan: php scripts/doctor.php
 */

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit('Jalankan skrip ini melalui terminal/CLI.');
}

$root = dirname(__DIR__);
$okCount = 0;
$warnCount = 0;
$failCount = 0;

$ok = static function (string $msg) use (&$okCount): void {
    $okCount++;
    echo "  [OK]   {$msg}\n";
};
$warn = static function (string $msg) use (&$warnCount): void {
    $warnCount++;
    echo "  [WARN] {$msg}\n";
};
$fail = static function (string $msg) use (&$failCount): void {
    $failCount++;
    echo "  [FAIL] {$msg}\n";
};

echo "=== SOSLINK Doctor ===\n";

// 1. Versi PHP
if (version_compare(PHP_VERSION, '8.2.0', '>=')) {
    $ok('PHP ' . PHP_VERSION . ' (' . PHP_OS_FAMILY . ')');
} else {
    $fail('PHP ' . PHP_VERSION . ' terlalu lama; dibutuhkan PHP >= 8.2 (disarankan 8.4).');
}

// 2. Ekstensi PHP
foreach (['pdo', 'pdo_pgsql', 'curl', 'openssl'] as $ext) {
    if (extension_loaded($ext)) {
        $ok("Ekstensi PHP '{$ext}' aktif");
    } else {
        $fail("Ekstensi PHP '{$ext}' belum aktif!");
        if ($ext === 'pdo_pgsql') {
            if (PHP_OS_FAMILY === 'Windows') {
                echo "         -> Windows/XAMPP: buka php.ini, hapus tanda ';' di depan extension=pdo_pgsql dan extension=pgsql\n";
            } elseif (PHP_OS_FAMILY === 'Darwin') {
                echo "         -> macOS: brew install php (pdo_pgsql sudah termasuk)\n";
            } else {
                echo "         -> Linux (Ubuntu/Debian): sudo apt install php-pgsql | Arch: sudo pacman -S php-pgsql\n";
            }
            echo "         -> Atau jalankan tanpa pasang PHP lewat Docker: docker compose up --build\n";
        }
    }
}

// 3. Cek file .env
$envPath = $root . '/.env';
if (is_file($envPath)) {
    $ok('File .env ditemukan');
} else {
    $warn('File .env belum ada (akan memakai MySQL lokal 127.0.0.1:3306 secara default).');
    echo "         -> Salin .env.example menjadi .env lalu isi DATABASE_URL Supabase Anda.\n";
}

// 4. Muat bootstrap & konfigurasi database
require $root . '/app/bootstrap.php';
$cfg = require $root . '/config/database.php';

$driver = (string) ($cfg['driver'] ?? 'mysql');
$host = (string) ($cfg['host'] ?? '127.0.0.1');
$port = (int) ($cfg['port'] ?? 3306);
$dbname = (string) ($cfg['dbname'] ?? '');

$ok("Target database: {$driver}://{$host}:{$port}/{$dbname}");

if (str_contains((string) ($cfg['pass'] ?? ''), 'YOUR_DB_PASSWORD') || str_contains($host, 'YOUR_PROJECT_REF')) {
    $fail('DATABASE_URL di .env masih berupa contoh placeholder (.env.example). Ganti dengan kredensial Supabase asli.');
}

// 5. Probe cepat port 6543 bila memakai Supabase pooler (cegah hang 90 detik di Wi-Fi kampus)
if ($driver === 'pgsql' && $port === 6543 && str_contains($host, 'pooler.supabase.com')) {
    $fp = @stream_socket_client("tcp://{$host}:6543", $errno, $errstr, 3);
    $sslOk = false;
    if ($fp !== false) {
        stream_set_timeout($fp, 3);
        fwrite($fp, pack('NN', 8, 80877103));
        $resp = fread($fp, 1);
        $sslOk = ($resp === 'S');
        fclose($fp);
    }
    if ($sslOk) {
        $ok('Port 6543 (Transaction Pooler) merespons normal di jaringan ini');
    } else {
        $warn('Port 6543 diblokir/timeout di Wi-Fi ini! Ubah :6543/ menjadi :5432/ pada DATABASE_URL di file .env lokal.');
        echo "         (Di Vercel/cloud, port 6543 tetap normal dan disarankan.)\n";
        echo "\nRingkasan: {$okCount} OK, {$warnCount} WARN, {$failCount} FAIL\n";
        exit($failCount > 0 ? 1 : 0);
    }
}

// 6. Tes koneksi live & cek tabel inti
if ($failCount === 0) {
    try {
        $pdo = \App\Core\Database::connection();
        $ok('Koneksi database berhasil (' . \App\Core\Database::driver() . ')');

        $expectedTables = [
            'roles', 'users', 'categories', 'regions', 'locations',
            'emergency_services', 'emergency_contacts', 'reports', 'report_queue',
            'report_status_history', 'report_attachments', 'saved_places',
            'favorite_services', 'graph_edges', 'activity_logs',
            'activity_snapshots', 'settings',
        ];
        if (\App\Core\Database::isPgsql()) {
            $existing = $pdo->query(
                "SELECT table_name FROM information_schema.tables WHERE table_schema = 'public' AND table_type = 'BASE TABLE'"
            )->fetchAll(PDO::FETCH_COLUMN);
        } else {
            $existing = $pdo->query(
                "SELECT TABLE_NAME FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE()"
            )->fetchAll(PDO::FETCH_COLUMN);
        }
        $missing = array_diff($expectedTables, $existing);
        if ($missing === []) {
            $ok('Seluruh 17 tabel inti tersedia' . (in_array('app_sessions', $existing, true) ? ' (+ app_sessions untuk Vercel)' : ''));
        } else {
            $fail('Tabel belum lengkap: ' . implode(', ', $missing) . ' (jalankan php database/migrate_to_supabase.php)');
        }

        $repCount = (int) $pdo->query('SELECT COUNT(*) FROM reports WHERE is_demo = 0')->fetchColumn();
        $ok("Laporan operasional terbaca: {$repCount} laporan");
    } catch (Throwable $e) {
        $fail('Koneksi database gagal: ' . $e->getMessage());
    }
}

echo "\nRingkasan: {$okCount} OK, {$warnCount} WARN, {$failCount} FAIL\n";
exit($failCount > 0 ? 1 : 0);
