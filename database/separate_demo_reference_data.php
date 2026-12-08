<?php
declare(strict_types=1);

/**
 * Memisahkan data referensi demonstrasi dari data operasional SOSLINK.
 *
 * - Menambah kolom is_demo pada users, categories, regions, locations,
 *   emergency_services, dan activity_logs bila belum ada.
 * - Menandai baris simulasi/contoh tanpa menghapusnya dan tanpa mengubah
 *   relasi foreign key yang sudah ada.
 * - Mengganti nama akun pengguna contoh agar tidak memakai kata "Demo".
 *
 * Aman dijalankan berulang kali.
 * Jalankan: php -c config/php.ini database/separate_demo_reference_data.php
 */
require dirname(__DIR__) . '/app/bootstrap.php';

use App\Core\Database;

$pdo = Database::connection();

function soslink_add_demo_column(PDO $pdo, string $table): bool
{
    $exists = (int) $pdo->query(
        "SELECT COUNT(*) FROM information_schema.COLUMNS
         WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = {$pdo->quote($table)}
           AND COLUMN_NAME = 'is_demo'"
    )->fetchColumn();

    if ($exists > 0) {
        return false;
    }

    $pdo->exec("ALTER TABLE {$table} ADD COLUMN is_demo TINYINT(1) NOT NULL DEFAULT 0");
    return true;
}

$added = [];
foreach (['users', 'categories', 'regions', 'locations', 'emergency_services', 'activity_logs'] as $table) {
    if (soslink_add_demo_column($pdo, $table)) {
        $added[] = $table;
    }
}

$flagged = [];

$pdo->exec(
    "UPDATE users SET name = 'Akun Pengguna'
     WHERE email = 'user@soslink.local' AND name LIKE '%Demo%'"
);

$flagged['users'] = (int) $pdo->exec(
    "UPDATE users SET is_demo = 1
     WHERE is_demo = 0
       AND (name LIKE 'DEMO -%' OR email LIKE 'user@soslink.local' OR email LIKE '%.demo@soslink.local')"
);

$flagged['categories'] = (int) $pdo->exec(
    "UPDATE categories SET is_demo = 1
     WHERE is_demo = 0 AND (name LIKE 'DEMO -%' OR slug LIKE 'demo-%')"
);

$flagged['regions'] = (int) $pdo->exec(
    "UPDATE regions SET is_demo = 1
     WHERE is_demo = 0 AND (name LIKE 'DEMO -%' OR code LIKE 'DEMO-%')"
);

$flagged['locations'] = (int) $pdo->exec(
    "UPDATE locations SET is_demo = 1
     WHERE is_demo = 0 AND (name LIKE 'DEMO -%' OR name LIKE '%(contoh)%')"
);

$flagged['emergency_services'] = (int) $pdo->exec(
    "UPDATE emergency_services SET is_demo = 1
     WHERE is_demo = 0
       AND (name LIKE 'DEMO -%' OR name LIKE '%(contoh)%' OR source_note LIKE 'DEMO:%')"
);

$flagged['activity_logs'] = (int) $pdo->exec(
    "UPDATE activity_logs SET is_demo = 1
     WHERE is_demo = 0 AND note LIKE '[DEMO]%'"
);

echo 'Kolom is_demo ditambahkan: ' . ($added === [] ? 'tidak ada (sudah ada)' : implode(', ', $added)) . ".\n";
foreach ($flagged as $table => $count) {
    echo "Baris ditandai sebagai data demonstrasi di {$table}: {$count}.\n";
}
