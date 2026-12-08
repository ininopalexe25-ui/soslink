<?php
declare(strict_types=1);

namespace App\Models;

use App\Core\Database;

final class FavoriteService
{
    public static function byUser(int $userId): array
    {
        $stmt = Database::connection()->prepare(
            'SELECT s.*, c.name AS category_name, r.name AS region_name
             FROM favorite_services f
             JOIN emergency_services s ON s.id = f.emergency_service_id
             JOIN categories c ON c.id = s.category_id
             JOIN regions r ON r.id = s.region_id
             WHERE f.user_id = :user AND s.is_demo = 0 ORDER BY f.created_at DESC'
        );
        $stmt->execute([':user' => $userId]);
        return $stmt->fetchAll();
    }

    public static function exists(int $userId, int $serviceId): bool
    {
        $stmt = Database::connection()->prepare(
            'SELECT COUNT(*) FROM favorite_services WHERE user_id = :user AND emergency_service_id = :service'
        );
        $stmt->execute([':user' => $userId, ':service' => $serviceId]);
        return (int) $stmt->fetchColumn() > 0;
    }

    public static function toggle(int $userId, int $serviceId): bool
    {
        if (self::exists($userId, $serviceId)) {
            $stmt = Database::connection()->prepare(
                'DELETE FROM favorite_services WHERE user_id = :user AND emergency_service_id = :service'
            );
            $stmt->execute([':user' => $userId, ':service' => $serviceId]);
            return false;
        }
        $stmt = Database::connection()->prepare(
            'INSERT INTO favorite_services (user_id, emergency_service_id) VALUES (:user, :service)'
        );
        $stmt->execute([':user' => $userId, ':service' => $serviceId]);
        return true;
    }

    public static function count(int $userId): int
    {
        $stmt = Database::connection()->prepare(
            'SELECT COUNT(*) FROM favorite_services f
             JOIN emergency_services s ON s.id = f.emergency_service_id
             WHERE f.user_id = :user AND s.is_demo = 0'
        );
        $stmt->execute([':user' => $userId]);
        return (int) $stmt->fetchColumn();
    }
}
