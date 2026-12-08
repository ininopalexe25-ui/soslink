<?php
declare(strict_types=1);

require __DIR__ . '/../assert.php';
require dirname(__DIR__, 2) . '/app/bootstrap.php';

use App\DataStructures\Queue;

$queue = new Queue();
check($queue->isEmpty(), 'Queue awal kosong');
$queue->enqueue('R1', 3);
$queue->enqueue('R2', 1);
$queue->enqueue('R3', 2);
$queue->enqueue('R4', 2);

check($queue->peek() === 'R2', 'Peek = R2 (prioritas tertinggi)');
check($queue->dequeue() === 'R2', 'Dequeue 1 = R2');
check($queue->dequeue() === 'R3', 'Dequeue 2 = R3 (prioritas 2, FIFO)');
check($queue->dequeue() === 'R4', 'Dequeue 3 = R4 (prioritas 2, FIFO)');
check($queue->dequeue() === 'R1', 'Dequeue 4 = R1 (prioritas 3)');
check($queue->isEmpty(), 'Queue kembali kosong');

echo "Queue test selesai.\n";
