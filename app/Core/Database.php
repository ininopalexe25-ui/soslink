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

            $options = [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES => !empty($config['emulate_prepares']),
            ];

            if (self::$driver === 'pgsql') {
                $timeout = max(2, (int) (getenv('DB_CONNECT_TIMEOUT') ?: 5));
                $buildPgDsn = static fn(int $port): string => sprintf(
                    'pgsql:host=%s;port=%d;dbname=%s;sslmode=%s;connect_timeout=%d',
                    $config['host'],
                    $port,
                    $config['dbname'],
                    $config['sslmode'] ?? 'require',
                    $timeout
                );

                try {
                    self::$pdo = new PDO($buildPgDsn((int) $config['port']), $config['user'], $config['pass'], $options);
                } catch (PDOException $e) {
                    // Fallback otomatis: bila port 6543 (Transaction Pooler) diblokir firewall Wi-Fi,
                    // coba sekali lagi lewat port 5432 (Session Pooler) di host Supabase yang sama.
                    $isPooler6543 = (int) $config['port'] === 6543
                        && str_contains((string) $config['host'], 'pooler.supabase.com');
                    $msg = strtolower($e->getMessage());
                    $isConnFail = str_contains($msg, 'timeout')
                        || str_contains($msg, '08006')
                        || str_contains($msg, 'could not connect')
                        || str_contains($msg, 'connection refused');

                    if ($isPooler6543 && $isConnFail) {
                        try {
                            $fallbackOptions = $options;
                            $fallbackOptions[PDO::ATTR_EMULATE_PREPARES] = false;
                            self::$pdo = new PDO($buildPgDsn(5432), $config['user'], $config['pass'], $fallbackOptions);
                        } catch (PDOException $e2) {
                            throw new PDOException(
                                'Koneksi database gagal (port 6543 & fallback 5432): ' . $e2->getMessage(),
                                (int) $e2->getCode()
                            );
                        }
                    } else {
                        throw new PDOException('Koneksi database gagal: ' . $e->getMessage(), (int) $e->getCode());
                    }
                }

                self::$pdo->exec("SET TIME ZONE 'Asia/Jakarta'");
            } else {
                $dsn = sprintf(
                    'mysql:host=%s;port=%d;dbname=%s;charset=%s',
                    $config['host'],
                    $config['port'],
                    $config['dbname'],
                    $config['charset'] ?? 'utf8mb4'
                );

                try {
                    self::$pdo = new PDO($dsn, $config['user'], $config['pass'], $options);
                } catch (PDOException $e) {
                    throw new PDOException('Koneksi database gagal: ' . $e->getMessage(), (int) $e->getCode());
                }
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
