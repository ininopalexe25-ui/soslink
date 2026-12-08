<?php
declare(strict_types=1);

namespace App\Models;

use App\Core\Database;

final class Role
{
    public static function all(): array
    {
        return Database::connection()->query('SELECT * FROM roles ORDER BY id')->fetchAll();
    }

    public static function find(int $id): ?array
    {
        $stmt = Database::connection()->prepare('SELECT * FROM roles WHERE id = :id LIMIT 1');
        $stmt->execute([':id' => $id]);
        $result = $stmt->fetch();
        return $result === false ? null : $result;
    }

    public static function findByName(string $name): ?array
    {
        $stmt = Database::connection()->prepare('SELECT * FROM roles WHERE name = :name LIMIT 1');
        $stmt->execute([':name' => $name]);
        $result = $stmt->fetch();
        return $result === false ? null : $result;
    }
}
