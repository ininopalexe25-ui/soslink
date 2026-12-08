<?php
declare(strict_types=1);

namespace App\Models;

use App\Core\Database;

final class EmergencyContact
{
    public static function globalContacts(): array
    {
        return Database::connection()->query(
            'SELECT ec.*, c.name AS category_name
             FROM emergency_contacts ec
             LEFT JOIN categories c ON c.id = ec.category_id
             WHERE ec.is_global = 1
             ORDER BY ec.sort_order, ec.name'
        )->fetchAll();
    }

    public static function byUser(int $userId): array
    {
        $stmt = Database::connection()->prepare(
            'SELECT ec.*, c.name AS category_name
             FROM emergency_contacts ec
             LEFT JOIN categories c ON c.id = ec.category_id
             WHERE ec.user_id = :user
             ORDER BY ec.sort_order, ec.name'
        );
        $stmt->execute([':user' => $userId]);
        return $stmt->fetchAll();
    }

    public static function find(int $id): ?array
    {
        $stmt = Database::connection()->prepare('SELECT * FROM emergency_contacts WHERE id = :id LIMIT 1');
        $stmt->execute([':id' => $id]);
        $result = $stmt->fetch();
        return $result === false ? null : $result;
    }

    public static function create(int $userId, array $data): int
    {
        $max = Database::connection()->prepare('SELECT COALESCE(MAX(sort_order), 0) + 1 FROM emergency_contacts WHERE user_id = :user');
        $max->execute([':user' => $userId]);
        $sort = (int) $max->fetchColumn();

        $stmt = Database::connection()->prepare(
            'INSERT INTO emergency_contacts (user_id, category_id, name, phone, description, is_global, sort_order)
             VALUES (:user, :category, :name, :phone, :description, 0, :sort)'
        );
        $stmt->execute([
            ':user' => $userId,
            ':category' => $data['category_id'] !== '' ? (int) $data['category_id'] : null,
            ':name' => $data['name'],
            ':phone' => $data['phone'],
            ':description' => $data['description'] !== '' ? $data['description'] : null,
            ':sort' => $sort,
        ]);
        return Database::lastInsertId('emergency_contacts');
    }

    public static function delete(int $id, int $userId): bool
    {
        $stmt = Database::connection()->prepare('DELETE FROM emergency_contacts WHERE id = :id AND user_id = :user');
        $stmt->execute([':id' => $id, ':user' => $userId]);
        return $stmt->rowCount() > 0;
    }
}
