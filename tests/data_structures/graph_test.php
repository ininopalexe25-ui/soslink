<?php
declare(strict_types=1);

require __DIR__ . '/../assert.php';
require dirname(__DIR__, 2) . '/app/bootstrap.php';

use App\DataStructures\Graph;

$graph = new Graph();
$graph->addEdge('A', 'B', 5.0);
$graph->addEdge('B', 'C', 3.0);
$graph->addEdge('A', 'C', 10.0);

$shortest = $graph->dijkstra('A', 'C');
check($shortest !== null, 'Rute A→C ditemukan');
check($shortest['path'] === ['A', 'B', 'C'], 'Dijkstra memilih A-B-C');
check(abs($shortest['distance'] - 8.0) < 0.001, 'Jarak Dijkstra = 8');

$bfs = $graph->bfs('A', 'C');
check($bfs['path'] === ['A', 'C'], 'BFS memilih A-C (jumlah titik paling sedikit)');
check($bfs['hops'] === 1, 'Jumlah lompatan BFS = 1');

$graph->addNode('D');
check($graph->dijkstra('A', 'D') === null, 'Simpul terpisah menghasilkan null');
check(count($graph->neighbors('B')) === 2, 'Tetangga B = 2 (A dan C)');

echo "Graph test selesai.\n";
