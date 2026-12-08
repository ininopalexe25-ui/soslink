<?php
declare(strict_types=1);

namespace App\Models;

use App\Core\Database;

final class Location
{
    public static function all(): array
    {
        return Database::connection()->query(
            'SELECT l.*, r.name AS region_name
             FROM locations l JOIN regions r ON r.id = l.region_id
             ORDER BY l.name'
        )->fetchAll();
    }

    /** Titik peta yang dapat ditampilkan sebagai lokasi operasional. */
    public static function operational(): array
    {
        return Database::connection()->query(
            'SELECT l.*, r.name AS region_name
             FROM locations l JOIN regions r ON r.id = l.region_id
             WHERE l.is_demo = 0 AND r.is_demo = 0
             ORDER BY l.name'
        )->fetchAll();
    }

    public static function find(int $id): ?array
    {
        $stmt = Database::connection()->prepare(
            'SELECT l.*, r.name AS region_name
             FROM locations l JOIN regions r ON r.id = l.region_id
             WHERE l.id = :id LIMIT 1'
        );
        $stmt->execute([':id' => $id]);
        $result = $stmt->fetch();
        return $result === false ? null : $result;
    }

    public static function create(array $data): int
    {
        $stmt = Database::connection()->prepare(
            'INSERT INTO locations (region_id, name, address, latitude, longitude)
             VALUES (:region, :name, :address, :lat, :lng)'
        );
        $stmt->execute([
            ':region' => (int) $data['region_id'],
            ':name' => $data['name'],
            ':address' => $data['address'] !== '' ? $data['address'] : null,
            ':lat' => (float) $data['latitude'],
            ':lng' => (float) $data['longitude'],
        ]);
        return Database::lastInsertId('locations');
    }

    public static function delete(int $id): bool
    {
        $stmt = Database::connection()->prepare('DELETE FROM locations WHERE id = :id');
        $stmt->execute([':id' => $id]);
        return $stmt->rowCount() > 0;
    }

    public static function count(): int
    {
        return (int) Database::connection()->query('SELECT COUNT(*) FROM locations')->fetchColumn();
    }

    /** Cari lokasi operasional terdekat dari koordinat (fallback saat region tidak dikirim klien). */
    public static function nearestOperational(float $lat, float $lng): ?array
    {
        $rows = self::operational();
        $best = null;
        $bestDistance = null;
        foreach ($rows as $row) {
            if ($row['latitude'] === null || $row['longitude'] === null) {
                continue;
            }
            $dLat = deg2rad($lat - (float) $row['latitude']);
            $dLng = deg2rad($lng - (float) $row['longitude']);
            $a = sin($dLat / 2) ** 2
                + cos(deg2rad((float) $row['latitude'])) * cos(deg2rad($lat)) * sin($dLng / 2) ** 2;
            $distance = 2 * 6371 * asin(min(1, sqrt($a)));
            if ($bestDistance === null || $distance < $bestDistance) {
                $bestDistance = $distance;
                $best = $row;
                $best['distance_km'] = $distance;
            }
        }
        return $best;
    }
}
