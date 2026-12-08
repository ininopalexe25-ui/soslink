<?php
declare(strict_types=1);

namespace App\DataStructures;

/** Tree dari baris data datar (parent_id) + traversal rekursif. */
final class Tree
{
    /** @return TreeNode[] */
    public static function build(array $rows, string $idKey = 'id', string $parentKey = 'parent_id'): array
    {
        $nodes = [];
        foreach ($rows as $row) {
            $id = (int) $row[$idKey];
            $nodes[$id] = new TreeNode($row);
        }

        $roots = [];
        foreach ($rows as $row) {
            $id = (int) $row[$idKey];
            $parentId = $row[$parentKey] ?? null;
            if ($parentId === null || !isset($nodes[(int) $parentId])) {
                $roots[] = $nodes[$id];
                continue;
            }
            $nodes[(int) $parentId]->children[] = $nodes[$id];
        }
        return $roots;
    }

    /** Traversal rekursif untuk cetakan berindentasi. */
    public static function render(array $nodes, int $depth = 0): array
    {
        $lines = [];
        foreach ($nodes as $node) {
            $lines[] = str_repeat('  ', $depth) . $node->value['name'];
            $lines = array_merge($lines, self::render($node->children, $depth + 1));
        }
        return $lines;
    }

    /** Keturunan rekursif dari sebuah simpul (tidak termasuk simpul itu sendiri). */
    public static function descendants(TreeNode $node): array
    {
        $result = [];
        foreach ($node->children as $child) {
            $result[] = $child;
            $result = array_merge($result, self::descendants($child));
        }
        return $result;
    }

    public static function find(array $nodes, int $id): ?TreeNode
    {
        foreach ($nodes as $node) {
            if ((int) $node->value['id'] === $id) {
                return $node;
            }
            $found = self::find($node->children, $id);
            if ($found !== null) {
                return $found;
            }
        }
        return null;
    }

    /** Opsi <select> bertingkat untuk form. */
    public static function options(array $nodes, int $depth = 0, string $labelKey = 'name'): array
    {
        $options = [];
        foreach ($nodes as $node) {
            $options[] = [
                'id' => (int) $node->value['id'],
                'name' => (string) ($node->value[$labelKey] ?? ''),
                'label' => str_repeat('— ', $depth) . (string) ($node->value[$labelKey] ?? ''),
                'depth' => $depth,
                'level' => (string) ($node->value['level'] ?? ''),
            ];
            $options = array_merge($options, self::options($node->children, $depth + 1, $labelKey));
        }
        return $options;
    }
}
