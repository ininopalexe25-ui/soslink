<?php
declare(strict_types=1);

namespace App\Services;

use App\DataStructures\Tree;
use App\Models\Region;

final class RegionTreeService
{
    public static function tree(bool $operationalOnly = false): array
    {
        return Tree::build($operationalOnly ? Region::operational() : Region::all());
    }

    public static function options(): array
    {
        return Tree::options(self::tree(true));
    }

    public static function render(): array
    {
        return Tree::render(self::tree(true));
    }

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
        return Region::path($id);
    }
}
