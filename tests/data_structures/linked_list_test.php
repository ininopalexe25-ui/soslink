<?php
declare(strict_types=1);

require __DIR__ . '/../assert.php';
require dirname(__DIR__, 2) . '/app/bootstrap.php';

use App\DataStructures\LinkedList;

$list = new LinkedList();
check($list->isEmpty(), 'Linked list awal kosong');
$list->append(['id' => 1, 'name' => 'A']);
$list->append(['id' => 2, 'name' => 'B']);
$list->append(['id' => 3, 'name' => 'C']);
check($list->count() === 3, 'Jumlah node = 3');

$removed = $list->removeWhere(static fn(array $item): bool => $item['id'] === 2);
check($removed, 'Node B berhasil dihapus');
check(array_column($list->toArray(), 'name') === ['A', 'C'], 'Isi setelah hapus = [A, C]');

$list->prepend(['id' => 4, 'name' => 'D']);
check(array_column($list->toArray(), 'name') === ['D', 'A', 'C'], 'Prepend D menghasilkan [D, A, C]');
$found = $list->find(static fn(array $item): bool => $item['name'] === 'C');
check($found !== null && $found['id'] === 3, 'Find menemukan node C');

echo "Linked list test selesai.\n";
