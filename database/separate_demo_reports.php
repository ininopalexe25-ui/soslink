<?php
declare(strict_types=1);

/**
 * Memisahkan laporan demonstrasi dari laporan operasional SOSLINK.
 *
 * - Menambah kolom reports.is_demo bila belum ada.
 * - Menandai laporan seed DEMO sehingga tidak dihitung sebagai laporan warga.
 * - Mengeluarkan laporan DEMO dari report_queue tanpa menghapus laporannya.
 *
 * Aman dijalankan berulang kali.
 * Jalankan: php -c config/php.ini database/separate_demo_reports.php
 */
require dirname(__DIR__) . '/app/bootstrap.php';

use App\Core\Database;

$pdo = Database::connection();

$hasColumn = (int) $pdo->query(
    "SELECT COUNT(*) FROM information_schema.COLUMNS
     WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'reports' AND COLUMN_NAME = 'is_demo'"
)->fetchColumn();

if ($hasColumn === 0) {
    $pdo->exec(
        'ALTER TABLE reports
         ADD COLUMN is_demo TINYINT(1) NOT NULL DEFAULT 0 AFTER status,
         ADD INDEX idx_reports_demo (is_demo, status, created_at)'
    );
    echo "Kolom reports.is_demo ditambahkan.\n";
}

$flagged = (int) $pdo->exec(
    "UPDATE reports SET is_demo = 1
     WHERE is_demo = 0
       AND (code LIKE 'DEMO-%'
            OR title LIKE '[DEMO]%'
            OR description LIKE 'DATA DEMONSTRASI%'
            OR reporter_name = 'Data DEMO')"
);

$removedFromQueue = (int) $pdo->exec(
    'DELETE q FROM report_queue q
     JOIN reports rp ON rp.id = q.report_id
     WHERE rp.is_demo = 1'
);

echo "Laporan demo ditandai: $flagged baris (total tetap tersimpan).\n";
echo "Antrean demo dikeluarkan: $removedFromQueue baris.\n";
