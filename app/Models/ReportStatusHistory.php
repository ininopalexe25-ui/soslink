<?php
declare(strict_types=1);

namespace App\Models;

use App\Core\Database;

final class ReportStatusHistory
{
    public static function add(int $reportId, ?int $adminId, ?string $from, string $to, string $note = ''): int
    {
        $stmt = Database::connection()->prepare(
            'INSERT INTO report_status_history (report_id, admin_id, from_status, to_status, note)
             VALUES (:report, :admin, :from, :to, :note)'
        );
        $stmt->execute([
            ':report' => $reportId,
            ':admin' => $adminId,
            ':from' => $from,
            ':to' => $to,
            ':note' => $note !== '' ? $note : null,
        ]);
        return Database::lastInsertId('report_status_history');
    }

    public static function byReport(int $reportId): array
    {
        $stmt = Database::connection()->prepare(
            'SELECT h.*, u.name AS admin_name
             FROM report_status_history h LEFT JOIN users u ON u.id = h.admin_id
             WHERE h.report_id = :report ORDER BY h.created_at DESC, h.id DESC'
        );
        $stmt->execute([':report' => $reportId]);
        return $stmt->fetchAll();
    }
}
