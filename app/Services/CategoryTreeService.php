<?php
declare(strict_types=1);

namespace App\Services;

use App\DataStructures\Tree;
use App\Models\Category;

final class CategoryTreeService
{
    public static function tree(bool $operationalOnly = false): array
    {
        return Tree::build($operationalOnly ? Category::operational() : Category::all());
    }

    public static function options(): array
    {
        return Tree::options(self::tree(true));
    }

    public static function render(): array
    {
        return Tree::render(self::tree(true));
    }

    /** Semua ID kategori di bawah sebuah kategori (inklusif). */
    public static function descendantIds(int $id): array
    {
        $node = Tree::find(self::tree(), $id);
        if ($node === null) {
            return [];
        }
        $ids = [(int) $node->value['id']];
        foreach (Tree::descendants($node) as $descendant) {
            $ids[] = (int) $descendant->value['id'];
        }
        return $ids;
    }

    public static function path(int $id): array
    {
        return Category::path($id);
    }
}
