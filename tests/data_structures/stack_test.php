<?php
declare(strict_types=1);

require __DIR__ . '/../assert.php';
require dirname(__DIR__, 2) . '/app/bootstrap.php';

use App\DataStructures\Stack;

$stack = new Stack();
check($stack->isEmpty(), 'Stack awal kosong');
$stack->push('A');
$stack->push('B');
$stack->push('C');
check($stack->count() === 3, 'Jumlah item setelah 3 push = 3');
check($stack->peek() === 'C', 'Peek mengembalikan C (teratas)');
check($stack->pop() === 'C', 'Pop pertama mengembalikan C (LIFO)');
check($stack->toArray() === ['B', 'A'], 'toArray menampilkan teratas lebih dulu');
check($stack->pop() === 'B' && $stack->pop() === 'A', 'Pop berikutnya B lalu A');
check($stack->isEmpty(), 'Stack kembali kosong');
check($stack->pop() === null, 'Pop pada stack kosong mengembalikan null');

echo "Stack test selesai.\n";
