<?php
declare(strict_types=1);

namespace App\Core;

use SessionHandlerInterface;

final class DbSessionHandler implements SessionHandlerInterface
{
    private int $ttl;

    public function __construct(?int $ttl = null)
    {
        $iniTtl = (int) ini_get('session.gc_maxlifetime');
        $this->ttl = $ttl ?? max(86400, $iniTtl > 0 ? $iniTtl : 86400);
    }

    public function open(string $path, string $name): bool
    {
        return true;
    }

    public function close(): bool
    {
        return true;
    }

    public function read(string $id): string|false
    {
        $stmt = Database::connection()->prepare(
            'SELECT payload FROM app_sessions WHERE id = :id AND last_activity >= :cutoff LIMIT 1'
        );
        $stmt->execute([
            ':id' => $id,
            ':cutoff' => time() - $this->ttl,
        ]);
        $payload = $stmt->fetchColumn();
        return $payload === false ? '' : (string) $payload;
    }

    public function write(string $id, string $data): bool
    {
        $pdo = Database::connection();
        $sql = Database::isPgsql()
            ? 'INSERT INTO app_sessions (id, payload, last_activity)
               VALUES (:id, :payload, :ts)
               ON CONFLICT (id) DO UPDATE
               SET payload = EXCLUDED.payload, last_activity = EXCLUDED.last_activity'
            : 'INSERT INTO app_sessions (id, payload, last_activity)
               VALUES (:id, :payload, :ts)
               ON DUPLICATE KEY UPDATE
               payload = VALUES(payload), last_activity = VALUES(last_activity)';
        $stmt = $pdo->prepare($sql);
        return $stmt->execute([
            ':id' => $id,
            ':payload' => $data,
            ':ts' => time(),
        ]);
    }

    public function destroy(string $id): bool
    {
        $stmt = Database::connection()->prepare('DELETE FROM app_sessions WHERE id = :id');
        return $stmt->execute([':id' => $id]);
    }

    public function gc(int $max_lifetime): int|false
    {
        $cutoff = time() - max($max_lifetime, 60);
        $stmt = Database::connection()->prepare('DELETE FROM app_sessions WHERE last_activity < :cutoff');
        $stmt->execute([':cutoff' => $cutoff]);
        return $stmt->rowCount();
    }
}
