<?php
declare(strict_types=1);

namespace App\Models;

use App\Core\Database;

final class User
{
    private static function select(string $where, array $params): ?array
    {
        $sql = 'SELECT u.*, r.name AS role_name
                FROM users u
                JOIN roles r ON r.id = u.role_id
                WHERE ' . $where . ' LIMIT 1';
        $stmt = Database::connection()->prepare($sql);
        $stmt->execute($params);
        $result = $stmt->fetch();
        return $result === false ? null : $result;
    }

    public static function find(int $id): ?array
    {
        return self::select('u.id = :id', [':id' => $id]);
    }

    public static function findByEmail(string $email): ?array
    {
        return self::select('u.email = :email', [':email' => $email]);
    }

    public static function all(): array
    {
        $sql = 'SELECT u.*, r.name AS role_name
                FROM users u JOIN roles r ON r.id = u.role_id
                ORDER BY u.id DESC';
        return Database::connection()->query($sql)->fetchAll();
    }

    /** Daftar akun untuk Kelola Pengguna, opsional difilter peran dan pencarian. */
    public static function filter(string $role = '', string $search = ''): array
    {
        $where = ['u.is_demo = 0'];
        $params = [];
        if ($role !== '') {
            $where[] = 'r.name = :role';
            $params[':role'] = $role;
        }
        if ($search !== '') {
            $op = Database::likeOperator();
            $where[] = "(u.name {$op} :search_name OR u.email {$op} :search_email OR u.phone {$op} :search_phone)";
            $params[':search_name'] = '%' . $search . '%';
            $params[':search_email'] = '%' . $search . '%';
            $params[':search_phone'] = '%' . $search . '%';
        }
        $sql = 'SELECT u.*, r.name AS role_name
                FROM users u JOIN roles r ON r.id = u.role_id'
            . ($where !== [] ? ' WHERE ' . implode(' AND ', $where) : '')
            . ' ORDER BY u.id DESC';
        $stmt = Database::connection()->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    public static function countByRole(string $role): int
    {
        $stmt = Database::connection()->prepare(
            'SELECT COUNT(*) FROM users u JOIN roles r ON r.id = u.role_id
             WHERE r.name = :role AND u.is_demo = 0'
        );
        $stmt->execute([':role' => $role]);
        return (int) $stmt->fetchColumn();
    }

    public static function create(array $data): int
    {
        $role = Role::findByName('user');
        $stmt = Database::connection()->prepare(
            'INSERT INTO users (role_id, name, email, password_hash, phone, is_active)
             VALUES (:role_id, :name, :email, :password_hash, :phone, 1)'
        );
        $stmt->execute([
            ':role_id' => $role['id'],
            ':name' => $data['name'],
            ':email' => $data['email'],
            ':password_hash' => password_hash($data['password'], PASSWORD_DEFAULT),
            ':phone' => $data['phone'] !== '' ? $data['phone'] : null,
        ]);
        return Database::lastInsertId('users');
    }

    public static function update(int $id, array $data): void
    {
        $stmt = Database::connection()->prepare(
            'UPDATE users SET name = :name, phone = :phone WHERE id = :id'
        );
        $stmt->execute([
            ':name' => $data['name'],
            ':phone' => $data['phone'] !== '' ? $data['phone'] : null,
            ':id' => $id,
        ]);
    }

    public static function updatePassword(int $id, string $password): void
    {
        $stmt = Database::connection()->prepare('UPDATE users SET password_hash = :hash WHERE id = :id');
        $stmt->execute([
            ':hash' => password_hash($password, PASSWORD_DEFAULT),
            ':id' => $id,
        ]);
    }

    public static function setRole(int $id, int $roleId): void
    {
        $stmt = Database::connection()->prepare('UPDATE users SET role_id = :role WHERE id = :id');
        $stmt->execute([':role' => $roleId, ':id' => $id]);
    }

    public static function setActive(int $id, int $active): void
    {
        $stmt = Database::connection()->prepare('UPDATE users SET is_active = :active WHERE id = :id');
        $stmt->execute([':active' => $active, ':id' => $id]);
    }

    public static function count(): int
    {
        return (int) Database::connection()->query('SELECT COUNT(*) FROM users')->fetchColumn();
    }
}
