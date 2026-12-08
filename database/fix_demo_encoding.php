<?php
declare(strict_types=1);

/**
 * Perbaikan data demo yang tersimpan sebagai mojibake (mis. "DEMO ÔÇö Ambulance").
 * Aman dijalankan berulang kali: hanya mengganti pola yang rusak.
 * Jalankan: php -c config/php.ini database/fix_demo_encoding.php
 */
require dirname(__DIR__) . '/app/bootstrap.php';

use App\Core\Database;

$pdo = Database::connection();
$search = ['ÔÇö', 'â€”', 'Ã¢â‚¬â„¢'];
$replace = ['-', '-', "'"];

$tables = $pdo->query("SELECT TABLE_NAME FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE()")->fetchAll(PDO::FETCH_COLUMN);
$changed = 0;

foreach ($tables as $table) {
    $columns = $pdo->query(
        "SELECT COLUMN_NAME FROM information_schema.COLUMNS
         WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = " . $pdo->quote($table) . "
         AND DATA_TYPE IN ('char','varchar','text','tinytext','mediumtext','longtext')"
    )->fetchAll(PDO::FETCH_COLUMN);

    foreach ($columns as $column) {
        $rows = $pdo->query("SELECT `$column` AS v, COUNT(*) AS n FROM `$table` GROUP BY `$column`")->fetchAll();
        foreach ($rows as $row) {
            $value = $row['v'];
            if (!is_string($value)) {
                continue;
            }
            $fixed = str_replace($search, $replace, $value);
            if ($fixed === $value) {
                continue;
            }
            $stmt = $pdo->prepare("UPDATE `$table` SET `$column` = ? WHERE `$column` = ?");
            $stmt->execute([$fixed, $value]);
            $changed += (int) $row['n'];
        }
    }
}

echo "Encoding demo diperbaiki: $changed nilai.\n";
