<?php
declare(strict_types=1);

namespace App\Models;

use App\Core\Database;

final class Report
{
    /** Laporan operasional selalu bukan data demonstrasi. */
    private const OPERATIONAL = 'rp.is_demo = 0';

    public static function generateCode(): string
    {
        $pdo = Database::connection();
        do {
            $code = 'SOS-' . date('Ymd') . '-' . strtoupper(bin2hex(random_bytes(2)));
            $stmt = $pdo->prepare('SELECT COUNT(*) FROM reports WHERE code = :code');
            $stmt->execute([':code' => $code]);
        } while ((int) $stmt->fetchColumn() > 0);
        return $code;
    }

    public static function create(array $data): array
    {
        $code = self::generateCode();
        $stmt = Database::connection()->prepare(
            'INSERT INTO reports
             (code, user_id, category_id, region_id, location_id, title, description,
              severity, status, is_demo, reporter_name, reporter_phone, latitude, longitude, address_text)
             VALUES
             (:code, :user, :category, :region, :location, :title, :description,
              :severity, :new, 0, :reporter_name, :reporter_phone, :lat, :lng, :address)'
        );
        $stmt->execute([
            ':code' => $code,
            ':user' => $data['user_id'] !== null ? (int) $data['user_id'] : null,
            ':category' => (int) $data['category_id'],
            ':region' => (int) $data['region_id'],
            ':location' => $data['location_id'] !== '' && $data['location_id'] !== null ? (int) $data['location_id'] : null,
            ':title' => $data['title'],
            ':description' => $data['description'],
            ':severity' => $data['severity'],
            ':new' => 'new',
            ':reporter_name' => $data['reporter_name'] !== '' ? $data['reporter_name'] : null,
            ':reporter_phone' => $data['reporter_phone'] !== '' ? $data['reporter_phone'] : null,
            ':lat' => $data['latitude'] !== '' && $data['latitude'] !== null ? (float) $data['latitude'] : null,
            ':lng' => $data['longitude'] !== '' && $data['longitude'] !== null ? (float) $data['longitude'] : null,
            ':address' => $data['address_text'] !== '' ? $data['address_text'] : null,
        ]);
        $id = Database::lastInsertId('reports');
        return ['id' => $id, 'code' => $code];
    }

    private const REGION_NAME_EXPR = "CASE
        WHEN rg.level = 'kelurahan' THEN CONCAT_WS(', ', rg.name, rg_p.name, rg_gp.name)
        WHEN rg.level IN ('kecamatan', 'kabupaten') THEN CONCAT_WS(', ', rg.name, rg_p.name)
        ELSE rg.name
    END AS region_name";

    private const REGION_JOINS = '
                LEFT JOIN regions rg ON rg.id = rp.region_id
                LEFT JOIN regions rg_p ON rg_p.id = rg.parent_id
                LEFT JOIN regions rg_gp ON rg_gp.id = rg_p.parent_id';

    private static function selectOne(string $where, array $params): ?array
    {
        $sql = 'SELECT rp.*, c.name AS category_name, ' . self::REGION_NAME_EXPR . ',
                       l.name AS location_name, u.name AS user_name,
                       q.priority, q.status AS queue_status
                FROM reports rp
                LEFT JOIN categories c ON c.id = rp.category_id' . self::REGION_JOINS . '
                LEFT JOIN locations l ON l.id = rp.location_id
                LEFT JOIN users u ON u.id = rp.user_id
                LEFT JOIN report_queue q ON q.id = (
                    SELECT MAX(q2.id) FROM report_queue q2 WHERE q2.report_id = rp.id
                )
                WHERE ' . self::OPERATIONAL . ' AND (' . $where . ') LIMIT 1';
        $stmt = Database::connection()->prepare($sql);
        $stmt->execute($params);
        $result = $stmt->fetch();
        return $result === false ? null : $result;
    }

    public static function find(int $id): ?array
    {
        return self::selectOne('rp.id = :id', [':id' => $id]);
    }

    public static function findByCode(string $code): ?array
    {
        return self::selectOne('rp.code = :code', [':code' => $code]);
    }

    public static function all(string $status = '', string $sort = 'latest'): array
    {
        $where = [self::OPERATIONAL];
        $params = [];
        if ($status !== '') {
            $where[] = 'rp.status = :status';
            $params[':status'] = $status;
        }

        $order = $sort === 'oldest' ? 'rp.created_at ASC, rp.id ASC' : 'rp.created_at DESC, rp.id DESC';
        $sql = 'SELECT rp.*, c.name AS category_name, ' . self::REGION_NAME_EXPR . ',
                       l.name AS location_name, u.name AS user_name,
                       q.priority, q.status AS queue_status
                FROM reports rp
                LEFT JOIN categories c ON c.id = rp.category_id' . self::REGION_JOINS . '
                LEFT JOIN locations l ON l.id = rp.location_id
                LEFT JOIN users u ON u.id = rp.user_id
                LEFT JOIN report_queue q ON q.id = (
                    SELECT MAX(q2.id) FROM report_queue q2 WHERE q2.report_id = rp.id
                )
                WHERE ' . implode(' AND ', $where) . '
                ORDER BY ' . $order;
        $stmt = Database::connection()->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    public static function byUser(int $userId): array
    {
        $stmt = Database::connection()->prepare(
            'SELECT rp.*, c.name AS category_name, ' . self::REGION_NAME_EXPR . '
             FROM reports rp
             LEFT JOIN categories c ON c.id = rp.category_id' . self::REGION_JOINS . '
             WHERE ' . self::OPERATIONAL . ' AND rp.user_id = :user
             ORDER BY rp.created_at DESC'
        );
        $stmt->execute([':user' => $userId]);
        return $stmt->fetchAll();
    }

    public static function recent(int $limit = 5): array
    {
        $stmt = Database::connection()->prepare(
            'SELECT rp.*, c.name AS category_name, ' . self::REGION_NAME_EXPR . '
             FROM reports rp
             LEFT JOIN categories c ON c.id = rp.category_id' . self::REGION_JOINS . '
             WHERE ' . self::OPERATIONAL . '
             ORDER BY rp.created_at DESC, rp.id DESC LIMIT :limit'
        );
        $stmt->bindValue(':limit', $limit, \PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll();
    }

    public static function updateStatus(int $id, string $status): void
    {
        $resolved = in_array($status, ['resolved', 'rejected'], true) ? date('Y-m-d H:i:s') : null;
        $stmt = Database::connection()->prepare(
            'UPDATE reports SET status = :status, resolved_at = :resolved
             WHERE id = :id AND is_demo = 0'
        );
        $stmt->execute([':status' => $status, ':resolved' => $resolved, ':id' => $id]);
    }

    public static function countByStatus(): array
    {
        $rows = Database::connection()->query(
            'SELECT status, COUNT(*) AS total FROM reports WHERE is_demo = 0 GROUP BY status'
        )->fetchAll();
        $result = ['new' => 0, 'queued' => 0, 'in_progress' => 0, 'resolved' => 0, 'rejected' => 0];
        foreach ($rows as $row) {
            $result[$row['status']] = (int) $row['total'];
        }
        return $result;
    }

    public static function countByDay(int $days = 7): array
    {
        $stmt = Database::connection()->prepare(
            'SELECT CAST(created_at AS DATE) AS day, COUNT(*) AS total
             FROM reports WHERE is_demo = 0
             GROUP BY CAST(created_at AS DATE) ORDER BY day DESC LIMIT :limit'
        );
        $stmt->bindValue(':limit', $days, \PDO::PARAM_INT);
        $stmt->execute();
        return array_reverse($stmt->fetchAll());
    }

    public static function count(): int
    {
        return (int) Database::connection()->query('SELECT COUNT(*) FROM reports WHERE is_demo = 0')->fetchColumn();
    }
}
