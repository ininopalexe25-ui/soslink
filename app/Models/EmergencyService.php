<?php
declare(strict_types=1);

namespace App\Models;

use App\Core\Database;
use PDO;

final class EmergencyService
{
    private static function baseSelect(): string
    {
        return 'SELECT s.*, c.name AS category_name, r.name AS region_name,
                       l.name AS location_name, l.latitude, l.longitude
                FROM emergency_services s
                JOIN categories c ON c.id = s.category_id
                JOIN regions r ON r.id = s.region_id
                LEFT JOIN locations l ON l.id = s.location_id';
    }

    public static function all(array $categoryIds = [], array $regionIds = [], string $search = ''): array
    {
        $where = ['s.is_active = 1', 's.is_demo = 0'];
        $params = [];

        if ($categoryIds !== []) {
            $placeholders = implode(',', array_fill(0, count($categoryIds), '?'));
            $where[] = 's.category_id IN (' . $placeholders . ')';
            $params = array_merge($params, array_map('intval', $categoryIds));
        }
        if ($regionIds !== []) {
            $placeholders = implode(',', array_fill(0, count($regionIds), '?'));
            $where[] = 's.region_id IN (' . $placeholders . ')';
            $params = array_merge($params, array_map('intval', $regionIds));
        }
        if ($search !== '') {
            $op = Database::likeOperator();
            $where[] = "(s.name {$op} ? OR s.phone {$op} ? OR s.description {$op} ?)";
            $like = '%' . $search . '%';
            $params[] = $like;
            $params[] = $like;
            $params[] = $like;
        }

        $sql = self::baseSelect() . ' WHERE ' . implode(' AND ', $where)
            . ' ORDER BY s.is_official DESC, s.name';
        $stmt = Database::connection()->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    public static function find(int $id): ?array
    {
        $stmt = Database::connection()->prepare(self::baseSelect() . ' WHERE s.id = :id LIMIT 1');
        $stmt->execute([':id' => $id]);
        $result = $stmt->fetch();
        return $result === false ? null : $result;
    }

    public static function allSimple(): array
    {
        return Database::connection()->query('SELECT id, name, phone FROM emergency_services ORDER BY name')->fetchAll();
    }

    public static function create(array $data): int
    {
        $stmt = Database::connection()->prepare(
            'INSERT INTO emergency_services
             (category_id, region_id, location_id, name, phone, description, address, is_official, is_active, source_note)
             VALUES (:category, :region, :location, :name, :phone, :description, :address, :official, 1, :source)'
        );
        $stmt->execute([
            ':category' => (int) $data['category_id'],
            ':region' => (int) $data['region_id'],
            ':location' => ($data['location_id'] !== '' && $data['location_id'] !== null) ? (int) $data['location_id'] : null,
            ':name' => $data['name'],
            ':phone' => $data['phone'],
            ':description' => $data['description'] !== '' ? $data['description'] : null,
            ':address' => $data['address'] !== '' ? $data['address'] : null,
            ':official' => isset($data['is_official']) ? 1 : 0,
            ':source' => $data['source_note'] !== '' ? $data['source_note'] : null,
        ]);
        return Database::lastInsertId('emergency_services');
    }

    public static function delete(int $id): bool
    {
        $stmt = Database::connection()->prepare('DELETE FROM emergency_services WHERE id = :id');
        $stmt->execute([':id' => $id]);
        return $stmt->rowCount() > 0;
    }

    /** Hanya layanan terverifikasi yang boleh ditampilkan sebagai nomor publik. */
    public static function count(): int
    {
        return (int) Database::connection()->query(
            'SELECT COUNT(*) FROM emergency_services WHERE is_active = 1 AND is_demo = 0 AND is_official = 1'
        )->fetchColumn();
    }
}
