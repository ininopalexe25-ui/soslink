<?php
declare(strict_types=1);

namespace App\Models;

use App\Core\Database;

final class Setting
{
    public static function all(): array
    {
        return Database::connection()->query('SELECT * FROM settings ORDER BY setting_group, setting_key')->fetchAll();
    }

    public static function get(string $key, ?string $default = null): ?string
    {
        $stmt = Database::connection()->prepare('SELECT setting_value FROM settings WHERE setting_key = :key LIMIT 1');
        $stmt->execute([':key' => $key]);
        $value = $stmt->fetchColumn();
        return $value === false ? $default : (string) $value;
    }

    public static function set(string $key, string $value, string $group = 'umum'): void
    {
        $pdo = Database::connection();
        if (Database::isPgsql()) {
            $stmt = $pdo->prepare(
                'INSERT INTO settings (setting_key, setting_value, setting_group)
                 VALUES (:key, :value, :group)
                 ON CONFLICT (setting_key)
                 DO UPDATE SET setting_value = EXCLUDED.setting_value, setting_group = EXCLUDED.setting_group'
            );
            $stmt->execute([
                ':key' => $key,
                ':value' => $value,
                ':group' => $group,
            ]);
            return;
        }

        $stmt = $pdo->prepare(
            'INSERT INTO settings (setting_key, setting_value, setting_group)
             VALUES (:key, :value, :group)
             ON DUPLICATE KEY UPDATE setting_value = :value2, setting_group = :group2'
        );
        $stmt->execute([
            ':key' => $key,
            ':value' => $value,
            ':group' => $group,
            ':value2' => $value,
            ':group2' => $group,
        ]);
    }
}
