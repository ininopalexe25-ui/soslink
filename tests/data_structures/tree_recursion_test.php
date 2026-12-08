<?php
declare(strict_types=1);

require __DIR__ . '/../assert.php';
require dirname(__DIR__, 2) . '/app/bootstrap.php';

use App\DataStructures\Tree;

$rows = [
    ['id' => 1, 'parent_id' => null, 'name' => 'Jawa Barat'],
    ['id' => 2, 'parent_id' => 1, 'name' => 'Kota Bandung'],
    ['id' => 3, 'parent_id' => 2, 'name' => 'Coblong'],
    ['id' => 4, 'parent_id' => 2, 'name' => 'Cidadap'],
    ['id' => 5, 'parent_id' => 1, 'name' => 'Garut'],
];

$roots = Tree::build($rows);
check(count($roots) === 1, 'Akar pohon = 1 (Jawa Barat)');
check($roots[0]->value['name'] === 'Jawa Barat', 'Akar benar');

$rendered = Tree::render($roots);
check($rendered === [
    'Jawa Barat',
    '  Kota Bandung',
    '    Coblong',
    '    Cidadap',
    '  Garut',
], 'Traversal rekursif menghasilkan indentasi benar');

$bandung = Tree::find($roots, 2);
check($bandung !== null, 'Node Kota Bandung ditemukan');
check(count(Tree::descendants($bandung)) === 2, 'Keturunan Kota Bandung = 2');

$options = Tree::options($roots);
check($options[2]['label'] === '— — Coblong', 'Opsi select bertingkat benar');

echo "Tree & recursion test selesai.\n";
