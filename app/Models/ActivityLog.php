<?php
declare(strict_types=1);

namespace App\Models;

use App\Core\Database;

final class ActivityLog
{
    public static function add(
        int $adminId,
        string $action,
        string $entityType,
        ?int $entityId,
        string $note,
        ?array $before,
        ?array $after
    ): int {
        $pdo = Database::connection();
        $ownsTransaction = !$pdo->inTransaction();
        if ($ownsTransaction) {
            $pdo->beginTransaction();
        }
        try {
            $stmt = $pdo->prepare(
                'INSERT INTO activity_logs (admin_id, action, entity_type, entity_id, note)
                 VALUES (:admin, :action, :type, :entity, :note)'
            );
            $stmt->execute([
                ':admin' => $adminId,
                ':action' => $action,
                ':type' => $entityType,
                ':entity' => $entityId,
                ':note' => $note !== '' ? $note : null,
            ]);
            $logId = Database::lastInsertId('activity_logs');

            $snapshot = $pdo->prepare(
                'INSERT INTO activity_snapshots (log_id, entity_type, entity_id, before_json, after_json)
                 VALUES (:log, :type, :entity, :before, :after)'
            );
            $snapshot->execute([
                ':log' => $logId,
                ':type' => $entityType,
                ':entity' => $entityId,
                ':before' => $before === null ? null : json_encode($before, JSON_UNESCAPED_UNICODE),
                ':after' => $after === null ? null : json_encode($after, JSON_UNESCAPED_UNICODE),
            ]);

            if ($ownsTransaction) {
                $pdo->commit();
            }
            return $logId;
        } catch (\Throwable $e) {
            if ($ownsTransaction) {
                $pdo->rollBack();
            }
            throw $e;
        }
    }

    public static function recent(int $limit = 50): array
    {
        $stmt = Database::connection()->prepare(
            'SELECT a.*, u.name AS admin_name
             FROM activity_logs a LEFT JOIN users u ON u.id = a.admin_id
             WHERE a.is_demo = 0
             ORDER BY a.created_at DESC, a.id DESC LIMIT :limit'
        );
        $stmt->bindValue(':limit', $limit, \PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll();
    }

    public static function undoable(): array
    {
        return Database::connection()->query(
            "SELECT a.*, s.before_json, s.after_json
             FROM activity_logs a
             JOIN activity_snapshots s ON s.log_id = a.id
             WHERE a.is_undone = 0 AND a.action <> 'undo' AND a.is_demo = 0
             ORDER BY a.created_at ASC, a.id ASC"
        )->fetchAll();
    }

    public static function markUndone(int $id): void
    {
        $stmt = Database::connection()->prepare('UPDATE activity_logs SET is_undone = 1 WHERE id = :id');
        $stmt->execute([':id' => $id]);
    }

    public static function snapshot(int $logId): ?array
    {
        $stmt = Database::connection()->prepare('SELECT * FROM activity_snapshots WHERE log_id = :log LIMIT 1');
        $stmt->execute([':log' => $logId]);
        $result = $stmt->fetch();
        return $result === false ? null : $result;
    }

    public static function count(): int
    {
        return (int) Database::connection()->query('SELECT COUNT(*) FROM activity_logs')->fetchColumn();
    }
}
