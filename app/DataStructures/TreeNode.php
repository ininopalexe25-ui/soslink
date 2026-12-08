<?php
declare(strict_types=1);

namespace App\DataStructures;

/** Simpul pohon kategori/wilayah. */
final class TreeNode
{
    public mixed $value;
    public array $children = [];
    public int $depth;

    public function __construct(mixed $value, int $depth = 0)
    {
        $this->value = $value;
        $this->depth = $depth;
    }
}
