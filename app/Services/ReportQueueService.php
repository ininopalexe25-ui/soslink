<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\Database;
use App\DataStructures\Queue;
use App\Models\Report;
use App\Models\ReportQueue;
use App\Models\ReportStatusHistory;

final class ReportQueueService
{
    public static function priorityFor(string $severity): int
    {
        return match ($severity) {
            'critical' => 1,
            'high' => 2,
            'medium' => 3,
            default => 4,
        };
    }

    public static function enqueueReport(int $reportId): void
    {
        $report = Report::find($reportId);
        if ($report === null) {
            return;
        }
        ReportQueue::enqueue($reportId, self::priorityFor($report['severity']));
        Report::updateStatus($reportId, 'queued');
        ReportStatusHistory::add($reportId, null, 'new', 'queued', 'Laporan masuk antrean otomatis.');
    }

    /** Memilih item berikutnya dengan Queue (prioritas + FIFO). */
    public static function next(): ?array
    {
        $queue = new Queue();
        foreach (ReportQueue::waiting() as $item) {
            $queue->enqueue($item, (int) $item['priority']);
        }
        return $queue->dequeue();
    }

    public static function dequeue(int $adminId): ?array
    {
        $pdo = Database::connection();
        $ownsTransaction = !$pdo->inTransaction();
        if ($ownsTransaction) {
            $pdo->beginTransaction();
        }

        try {
            $next = self::next();
            if ($next === null) {
                if ($ownsTransaction) {
                    $pdo->commit();
                }
                return null;
            }

            $claimed = ReportQueue::claim((int) $next['id'], $adminId);
            if (!$claimed) {
                if ($ownsTransaction) {
                    $pdo->rollBack();
                }
                return null;
            }

            Report::updateStatus((int) $next['report_id'], 'in_progress');
            ReportStatusHistory::add(
                (int) $next['report_id'],
                $adminId,
                'queued',
                'in_progress',
                'Diambil dari antrean oleh admin.'
            );
            ActivityLogService::record(
                $adminId,
                'dequeue',
                'report',
                (int) $next['report_id'],
                'Mengambil laporan ' . $next['code'] . ' dari antrean.',
                ['status' => 'queued'],
                ['status' => 'in_progress']
            );

            if ($ownsTransaction) {
                $pdo->commit();
            }
            return $next;
        } catch (\Throwable $e) {
            if ($ownsTransaction) {
                $pdo->rollBack();
            }
            throw $e;
        }
    }

    public static function waitingCount(): int
    {
        return ReportQueue::countWaiting();
    }
}
