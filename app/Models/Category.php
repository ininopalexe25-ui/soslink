<?php
declare(strict_types=1);

namespace App\Models;

use App\Core\Database;

final class Category
{
    public static function all(bool $onlyActive = true): array
    {
        $sql = 'SELECT * FROM categories ' . ($onlyActive ? 'WHERE is_active = 1 ' : '')
            . 'ORDER BY parent_id IS NOT NULL, parent_id, sort_order, name';
        return Database::connection()->query($sql)->fetchAll();
    }

    /** Kategori yang dipakai laporan dan direktori operasional. */
    public static function operational(bool $onlyActive = true): array
    {
        $sql = 'SELECT * FROM categories WHERE is_demo = 0 ' . ($onlyActive ? 'AND is_active = 1 ' : '')
            . 'ORDER BY parent_id IS NOT NULL, parent_id, sort_order, name';
        return Database::connection()->query($sql)->fetchAll();
    }

    public static function find(int $id): ?array
    {
        $stmt = Database::connection()->prepare('SELECT * FROM categories WHERE id = :id LIMIT 1');
        $stmt->execute([':id' => $id]);
        $result = $stmt->fetch();
        return $result === false ? null : $result;
    }

    public static function children(?int $parentId): array
    {
        $stmt = Database::connection()->prepare(
            'SELECT * FROM categories WHERE parent_id ' . ($parentId === null ? 'IS NULL' : '= :parent')
            . ' ORDER BY sort_order, name'
        );
        if ($parentId !== null) {
            $stmt->bindValue(':parent', $parentId, \PDO::PARAM_INT);
        }
        $stmt->execute();
        return $stmt->fetchAll();
    }

    /** Traversal rekursif: mengumpulkan semua keturunan beserta dirinya. */
    public static function descendants(int $id, array &$visited = []): array
    {
        if (isset($visited[$id])) {
            return [];
        }
        $visited[$id] = true;
        $self = self::find($id);
        $result = $self === null ? [] : [$self];
        foreach (self::children($id) as $child) {
            $result = array_merge($result, self::descendants((int) $child['id'], $visited));
        }
        return $result;
    }

    public static function path(int $id): array
    {
        $path = [];
        $guard = 0;
        while ($id && $guard++ < 20) {
            $node = self::find($id);
            if ($node === null) {
                break;
            }
            array_unshift($path, $node);
            $id = $node['parent_id'] === null ? 0 : (int) $node['parent_id'];
        }
        return $path;
    }

    public static function create(array $data): int
    {
        $stmt = Database::connection()->prepare(
            'INSERT INTO categories (parent_id, name, slug, icon, sort_order)
             VALUES (:parent, :name, :slug, :icon, :sort)'
        );
        $stmt->execute([
            ':parent' => $data['parent_id'] !== '' ? (int) $data['parent_id'] : null,
            ':name' => $data['name'],
            ':slug' => $data['slug'],
            ':icon' => $data['icon'] !== '' ? $data['icon'] : null,
            ':sort' => (int) ($data['sort_order'] ?? 0),
        ]);
        return Database::lastInsertId('categories');
    }

    public static function delete(int $id): bool
    {
        $stmt = Database::connection()->prepare('DELETE FROM categories WHERE id = :id');
        $stmt->execute([':id' => $id]);
        return $stmt->rowCount() > 0;
    }
}
