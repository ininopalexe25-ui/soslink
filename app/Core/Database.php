<?php
declare(strict_types=1);

namespace App\Core;

use PDO;
use PDOException;

final class Database
{
    private static ?PDO $pdo = null;
    private static ?string $driver = null;

    public static function connection(): PDO
    {
        if (self::$pdo === null) {
            $config = require BASE_PATH . '/config/database.php';
            self::$driver = (string) ($config['driver'] ?? 'mysql');

            if (self::$driver === 'pgsql') {
                $dsn = sprintf(
                    'pgsql:host=%s;port=%d;dbname=%s;sslmode=%s',
                    $config['host'],
                    $config['port'],
                    $config['dbname'],
                    $config['sslmode'] ?? 'require'
                );
            } else {
                $dsn = sprintf(
                    'mysql:host=%s;port=%d;dbname=%s;charset=%s',
                    $config['host'],
                    $config['port'],
                    $config['dbname'],
                    $config['charset'] ?? 'utf8mb4'
                );
            }

            try {
                self::$pdo = new PDO($dsn, $config['user'], $config['pass'], [
                    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                    PDO::ATTR_EMULATE_PREPARES => !empty($config['emulate_prepares']),
                ]);

                if (self::$driver === 'pgsql') {
                    self::$pdo->exec("SET TIME ZONE 'Asia/Jakarta'");
                }
            } catch (PDOException $e) {
                throw new PDOException('Koneksi database gagal: ' . $e->getMessage(), (int) $e->getCode());
            }
        }

        return self::$pdo;
    }

    public static function driver(): string
    {
        if (self::$driver === null) {
            $config = require BASE_PATH . '/config/database.php';
            self::$driver = (string) ($config['driver'] ?? 'mysql');
        }

        return self::$driver;
    }

    public static function isPgsql(): bool
    {
        return self::driver() === 'pgsql';
    }

    public static function likeOperator(): string
    {
        return self::isPgsql() ? 'ILIKE' : 'LIKE';
    }

    public static function lastInsertId(string $table, string $column = 'id'): int
    {
        $pdo = self::connection();
        if (self::isPgsql()) {
            if (!preg_match('/^[a-z_]+$/', $table) || !preg_match('/^[a-z_]+$/', $column)) {
                throw new \InvalidArgumentException('Nama tabel atau kolom tidak valid untuk sequence.');
            }
            return (int) $pdo->lastInsertId($table . '_' . $column . '_seq');
        }

        return (int) $pdo->lastInsertId();
    }

    public static function syncSequence(string $table, string $column = 'id'): void
    {
        if (!self::isPgsql()) {
            return;
        }
        if (!preg_match('/^[a-z_]+$/', $table) || !preg_match('/^[a-z_]+$/', $column)) {
            throw new \InvalidArgumentException('Nama tabel atau kolom tidak valid untuk sinkronisasi sequence.');
        }

        $sql = sprintf(
            "SELECT setval(pg_get_serial_sequence('%s', '%s'), COALESCE(MAX(%s), 1), MAX(%s) IS NOT NULL) FROM %s",
            $table,
            $column,
            $column,
            $column,
            $table
        );
        self::connection()->exec($sql);
    }
}
