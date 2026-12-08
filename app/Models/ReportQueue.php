<?php
declare(strict_types=1);

namespace App\Models;

use App\Core\Database;

final class ReportQueue
{
    public static function enqueue(int $reportId, int $priority): int
    {
        $stmt = Database::connection()->prepare(
            'INSERT INTO report_queue (report_id, priority, status) VALUES (:report, :priority, :waiting)'
        );
        $stmt->execute([':report' => $reportId, ':priority' => $priority, ':waiting' => 'waiting']);
        return Database::lastInsertId('report_queue');
    }

    private static function select(string $where, string $order = '', array $params = []): array
    {
        $sql = "SELECT q.*, rp.code, rp.title, rp.severity, rp.status AS report_status,
                       c.name AS category_name,
                       CASE
                           WHEN rg.level = 'kelurahan' THEN CONCAT_WS(', ', rg.name, rg_p.name, rg_gp.name)
                           WHEN rg.level IN ('kecamatan', 'kabupaten') THEN CONCAT_WS(', ', rg.name, rg_p.name)
                           ELSE rg.name
                       END AS region_name,
                       u.name AS admin_name
                FROM report_queue q
                JOIN reports rp ON rp.id = q.report_id
                LEFT JOIN categories c ON c.id = rp.category_id
                LEFT JOIN regions rg ON rg.id = rp.region_id
                LEFT JOIN regions rg_p ON rg_p.id = rg.parent_id
                LEFT JOIN regions rg_gp ON rg_gp.id = rg_p.parent_id
                LEFT JOIN users u ON u.id = q.admin_id
                WHERE (" . $where . ') AND rp.is_demo = 0 ORDER BY ' . ($order !== '' ? $order : 'q.enqueued_at DESC');
        $stmt = Database::connection()->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    public static function waiting(): array
    {
        return self::select("q.status = 'waiting'", 'q.priority ASC, q.enqueued_at ASC');
    }

    public static function processing(): array
    {
        return self::select("q.status = 'processing'", 'q.dequeued_at DESC');
    }

    public static function findByReport(int $reportId): ?array
    {
        $rows = self::select('q.report_id = :rid', 'q.id DESC', [':rid' => $reportId]);
        return $rows[0] ?? null;
    }

    public static function claim(int $queueId, int $adminId): bool
    {
        $stmt = Database::connection()->prepare(
            "UPDATE report_queue
             SET status = 'processing', admin_id = :admin, dequeued_at = NOW()
             WHERE id = :id AND status = 'waiting'"
        );
        $stmt->execute([':admin' => $adminId, ':id' => $queueId]);
        return $stmt->rowCount() > 0;
    }

    public static function complete(int $queueId): void
    {
        $stmt = Database::connection()->prepare("UPDATE report_queue SET status = 'done' WHERE id = :id");
        $stmt->execute([':id' => $queueId]);
    }

    public static function countWaiting(): int
    {
        return (int) Database::connection()->query(
            "SELECT COUNT(*) FROM report_queue q
             JOIN reports rp ON rp.id = q.report_id
             WHERE q.status = 'waiting' AND rp.is_demo = 0"
        )->fetchColumn();
    }

    public static function countProcessing(): int
    {
        return (int) Database::connection()->query(
            "SELECT COUNT(*) FROM report_queue q
             JOIN reports rp ON rp.id = q.report_id
             WHERE q.status = 'processing' AND rp.is_demo = 0"
        )->fetchColumn();
    }
}
