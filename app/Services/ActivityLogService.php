<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\Database;
use App\DataStructures\Stack;
use App\Models\ActivityLog;
use App\Models\Setting;

final class ActivityLogService
{
    public static function record(
        int $adminId,
        string $action,
        string $entityType,
        ?int $entityId,
        string $note,
        ?array $before = null,
        ?array $after = null
    ): int {
        return ActivityLog::add($adminId, $action, $entityType, $entityId, $note, $before, $after);
    }

    /** Membangun Stack dari log yang belum di-undo (urutan LIFO saat dipop). */
    public static function buildStack(): Stack
    {
        $stack = new Stack();
        foreach (ActivityLog::undoable() as $row) {
            $stack->push($row);
        }
        return $stack;
    }

    public static function undo(int $adminId): ?array
    {
        $item = self::buildStack()->pop();
        if ($item === null) {
            return null;
        }

        $before = json_decode((string) $item['before_json'], true);
        $after = json_decode((string) $item['after_json'], true);
        if (!is_array($before)) {
            return null;
        }

        $pdo = Database::connection();
        $ownsTransaction = !$pdo->inTransaction();
        if ($ownsTransaction) {
            $pdo->beginTransaction();
        }

        try {
            self::restore((string) $item['entity_type'], (int) $item['entity_id'], $before);
            ActivityLog::markUndone((int) $item['id']);
            ActivityLog::add(
                $adminId,
                'undo',
                (string) $item['entity_type'],
                (int) $item['entity_id'],
                'Undo untuk aksi: ' . $item['action'],
                is_array($after) ? $after : null,
                $before
            );
            if ($ownsTransaction) {
                $pdo->commit();
            }
            return $item;
        } catch (\Throwable $e) {
            if ($ownsTransaction) {
                $pdo->rollBack();
            }
            throw $e;
        }
    }

    private static function restore(string $type, int $id, array $before): void
    {
        $map = [
            'emergency_service' => ['emergency_services', ['id', 'category_id', 'region_id', 'location_id', 'name', 'phone', 'description', 'address', 'is_official', 'is_active', 'source_note']],
            'report' => ['reports', ['id', 'code', 'user_id', 'category_id', 'region_id', 'location_id', 'title', 'description', 'severity', 'status', 'reporter_name', 'reporter_phone', 'latitude', 'longitude', 'address_text', 'created_at', 'resolved_at']],
            'user' => ['users', ['id', 'role_id', 'name', 'email', 'password_hash', 'phone', 'is_active']],
            'setting' => ['settings', ['id', 'setting_key', 'setting_value', 'setting_group']],
            'location' => ['locations', ['id', 'region_id', 'name', 'address', 'latitude', 'longitude']],
            'category' => ['categories', ['id', 'parent_id', 'name', 'slug', 'icon', 'sort_order', 'is_active']],
            'region' => ['regions', ['id', 'parent_id', 'name', 'level', 'code', 'sort_order']],
            'graph_edge' => ['graph_edges', ['id', 'from_location_id', 'to_location_id', 'distance_km', 'travel_minutes']],
        ];

        if (!isset($map[$type])) {
            return;
        }
        [$table, $allowed] = $map[$type];

        // Aksi "create": undo berarti menghapus baris yang baru dibuat.
        if (!empty($before['__undo_delete__'])) {
            self::deleteRow($table, $id);
            return;
        }

        $row = $before;
        $row['id'] = $id;
        if ($type === 'setting' && !isset($row['id'])) {
            $setting = Setting::all();
            foreach ($setting as $entry) {
                if ($entry['setting_key'] === ($before['setting_key'] ?? '')) {
                    $row['id'] = (int) $entry['id'];
                    break;
                }
            }
        }
        self::upsert($table, $row, $allowed);
    }

    private static function upsert(string $table, array $row, array $allowed): void
    {
        $data = [];
        foreach ($allowed as $column) {
            if (array_key_exists($column, $row)) {
                $data[$column] = $row[$column];
            }
        }
        if (!isset($data['id'])) {
            return;
        }

        $pdo = Database::connection();
        $id = (int) $data['id'];

        $checkStmt = $pdo->prepare('SELECT 1 FROM ' . $table . ' WHERE id = :id LIMIT 1');
        $checkStmt->execute([':id' => $id]);
        $exists = $checkStmt->fetchColumn() !== false;

        if ($exists) {
            $updateData = $data;
            unset($updateData['id']);

            if ($table === 'reports' && isset($updateData['status']) && !array_key_exists('resolved_at', $updateData)) {
                if (in_array((string) $updateData['status'], ['new', 'queued', 'in_progress'], true)) {
                    $updateData['resolved_at'] = null;
                }
            }

            if ($updateData === []) {
                return;
            }

            $setParts = [];
            foreach (array_keys($updateData) as $column) {
                $setParts[] = $column . ' = :' . $column;
            }

            $sql = 'UPDATE ' . $table . ' SET ' . implode(', ', $setParts) . ' WHERE id = :id';
            $stmt = $pdo->prepare($sql);
            foreach ($updateData as $key => $value) {
                $paramType = $value === null ? \PDO::PARAM_NULL : (is_int($value) ? \PDO::PARAM_INT : \PDO::PARAM_STR);
                $stmt->bindValue(':' . $key, $value, $paramType);
            }
            $stmt->bindValue(':id', $id, \PDO::PARAM_INT);
            $stmt->execute();

            if ($table === 'reports' && isset($updateData['status'])) {
                self::syncReportQueueStatus($id, (string) $updateData['status']);
            }
            return;
        }

        $columns = array_keys($data);
        $placeholders = array_map(static fn(string $column): string => ':' . $column, $columns);
        $sql = 'INSERT INTO ' . $table . ' (' . implode(', ', $columns) . ') VALUES ('
            . implode(', ', $placeholders) . ')';
        $stmt = $pdo->prepare($sql);
        foreach ($data as $key => $value) {
            $paramType = $value === null ? \PDO::PARAM_NULL : (is_int($value) ? \PDO::PARAM_INT : \PDO::PARAM_STR);
            $stmt->bindValue(':' . $key, $value, $paramType);
        }
        $stmt->execute();
        Database::syncSequence($table);

        if ($table === 'reports' && isset($data['status'])) {
            self::syncReportQueueStatus($id, (string) $data['status']);
        }
    }

    private static function syncReportQueueStatus(int $reportId, string $reportStatus): void
    {
        $pdo = Database::connection();
        if ($reportStatus === 'queued') {
            $stmt = $pdo->prepare(
                "UPDATE report_queue
                 SET status = 'waiting', dequeued_at = NULL, admin_id = NULL
                 WHERE report_id = :rid"
            );
            $stmt->execute([':rid' => $reportId]);
        } elseif ($reportStatus === 'in_progress') {
            $stmt = $pdo->prepare(
                "UPDATE report_queue
                 SET status = 'processing'
                 WHERE report_id = :rid"
            );
            $stmt->execute([':rid' => $reportId]);
        } elseif (in_array($reportStatus, ['resolved', 'rejected'], true)) {
            $stmt = $pdo->prepare(
                "UPDATE report_queue
                 SET status = 'done'
                 WHERE report_id = :rid"
            );
            $stmt->execute([':rid' => $reportId]);
        }
    }

    private static function deleteRow(string $table, int $id): void
    {
        $stmt = Database::connection()->prepare('DELETE FROM ' . $table . ' WHERE id = :id');
        $stmt->execute([':id' => $id]);
    }
}
