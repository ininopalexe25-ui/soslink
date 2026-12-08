<?php
declare(strict_types=1);

namespace App\Models;

use App\Core\Database;

final class SavedPlace
{
    public static function byUser(int $userId): array
    {
        $stmt = Database::connection()->prepare(
            'SELECT sp.*, l.name AS location_name, l.address, l.latitude, l.longitude,
                    r.name AS region_name
             FROM saved_places sp
             JOIN locations l ON l.id = sp.location_id
             JOIN regions r ON r.id = l.region_id
             WHERE sp.user_id = :user AND l.is_demo = 0 ORDER BY sp.created_at DESC'
        );
        $stmt->execute([':user' => $userId]);
        return $stmt->fetchAll();
    }

    public static function exists(int $userId, int $locationId): bool
    {
        $stmt = Database::connection()->prepare(
            'SELECT COUNT(*) FROM saved_places WHERE user_id = :user AND location_id = :location'
        );
        $stmt->execute([':user' => $userId, ':location' => $locationId]);
        return (int) $stmt->fetchColumn() > 0;
    }

    public static function add(int $userId, int $locationId, string $label): bool
    {
        if (self::exists($userId, $locationId)) {
            return false;
        }
        $stmt = Database::connection()->prepare(
            'INSERT INTO saved_places (user_id, location_id, label) VALUES (:user, :location, :label)'
        );
        $stmt->execute([
            ':user' => $userId,
            ':location' => $locationId,
            ':label' => $label !== '' ? $label : null,
        ]);
        return true;
    }

    public static function delete(int $id, int $userId): bool
    {
        $stmt = Database::connection()->prepare('DELETE FROM saved_places WHERE id = :id AND user_id = :user');
        $stmt->execute([':id' => $id, ':user' => $userId]);
        return $stmt->rowCount() > 0;
    }

    public static function count(int $userId): int
    {
        $stmt = Database::connection()->prepare('SELECT COUNT(*) FROM saved_places WHERE user_id = :user');
        $stmt->execute([':user' => $userId]);
        return (int) $stmt->fetchColumn();
    }
}
