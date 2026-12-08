<?php
declare(strict_types=1);

require dirname(__DIR__) . '/app/bootstrap.php';

use App\Core\Database;

$pdo = Database::connection();
$isPgsql = Database::isPgsql();
$needles = ['ÔÇö', 'â€”', 'Ã©', 'Ã ', 'ï¿½'];
$tables = $isPgsql
    ? $pdo->query("SELECT table_name FROM information_schema.tables WHERE table_schema = 'public' AND table_type = 'BASE TABLE'")->fetchAll(PDO::FETCH_COLUMN)
    : $pdo->query("SELECT TABLE_NAME FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE()")->fetchAll(PDO::FETCH_COLUMN);
$total = 0;
foreach ($tables as $table) {
    $columns = $isPgsql
        ? $pdo->query("SELECT column_name FROM information_schema.columns WHERE table_schema = 'public' AND table_name = " . $pdo->quote($table) . " AND data_type IN ('character','character varying','text')")->fetchAll(PDO::FETCH_COLUMN)
        : $pdo->query("SELECT COLUMN_NAME FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = " . $pdo->quote($table) . " AND DATA_TYPE IN ('char','varchar','text','tinytext','mediumtext','longtext')")->fetchAll(PDO::FETCH_COLUMN);
    foreach ($columns as $column) {
        $q = $isPgsql ? '"' : '`';
        $rows = $pdo->query("SELECT {$q}{$column}{$q} AS v FROM {$q}{$table}{$q}")->fetchAll(PDO::FETCH_COLUMN);
        foreach ($rows as $value) {
            if (!is_string($value)) {
                continue;
            }
            foreach ($needles as $needle) {
                if (strpos($value, $needle) !== false) {
                    echo "$table.$column: " . substr($value, 0, 120) . "\n";
                    $total++;
                    break;
                }
            }
        }
    }
}
echo "TOTAL=$total\n";
