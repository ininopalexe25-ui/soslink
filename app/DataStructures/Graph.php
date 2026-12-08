<?php
declare(strict_types=1);

namespace App\DataStructures;

use SplPriorityQueue;

/** Graph tak berarah (disimpan dua arah) dengan Dijkstra dan BFS. */
final class Graph
{
    private array $adjacency = [];

    public function addNode(int|string $id): void
    {
        if (!isset($this->adjacency[$id])) {
            $this->adjacency[$id] = [];
        }
    }

    public function addEdge(int|string $from, int|string $to, float $weight): void
    {
        $this->addNode($from);
        $this->addNode($to);
        $this->adjacency[$from][$to] = $weight;
        $this->adjacency[$to][$from] = $weight;
    }

    public function neighbors(int|string $id): array
    {
        return $this->adjacency[$id] ?? [];
    }

    public function nodes(): array
    {
        return array_keys($this->adjacency);
    }

    /** @return array{path: array, distance: float}|null */
    public function dijkstra(int|string $start, int|string $end): ?array
    {
        if (!isset($this->adjacency[$start]) || !isset($this->adjacency[$end])) {
            return null;
        }

        $dist = [];
        $previous = [];
        foreach ($this->adjacency as $node => $_) {
            $dist[$node] = INF;
        }
        $dist[$start] = 0.0;

        $queue = new SplPriorityQueue();
        $queue->setExtractFlags(SplPriorityQueue::EXTR_DATA);
        $queue->insert(['node' => $start, 'distance' => 0.0], 0);

        while (!$queue->isEmpty()) {
            /** @var array{node: mixed, distance: float} $current */
            $current = $queue->extract();
            $node = $current['node'];

            if ($current['distance'] > $dist[$node]) {
                continue;
            }
            if ($node === $end) {
                break;
            }

            foreach ($this->adjacency[$node] as $neighbor => $weight) {
                $candidate = $dist[$node] + $weight;
                if ($candidate < $dist[$neighbor]) {
                    $dist[$neighbor] = $candidate;
                    $previous[$neighbor] = $node;
                    $queue->insert(['node' => $neighbor, 'distance' => $candidate], -$candidate);
                }
            }
        }

        if ($dist[$end] === INF) {
            return null;
        }

        return ['path' => $this->reconstruct($previous, $start, $end), 'distance' => $dist[$end]];
    }

    /** Jalur dengan jumlah titik paling sedikit. */
    public function bfs(int|string $start, int|string $end): ?array
    {
        if (!isset($this->adjacency[$start]) || !isset($this->adjacency[$end])) {
            return null;
        }
        $visited = [$start => true];
        $queue = [[$start]];
        while ($queue !== []) {
            $path = array_shift($queue);
            $node = $path[count($path) - 1];
            if ($node === $end) {
                return ['path' => $path, 'hops' => count($path) - 1];
            }
            foreach ($this->adjacency[$node] as $neighbor => $_) {
                if (!isset($visited[$neighbor])) {
                    $visited[$neighbor] = true;
                    $next = $path;
                    $next[] = $neighbor;
                    $queue[] = $next;
                }
            }
        }
        return null;
    }

    private function reconstruct(array $previous, int|string $start, int|string $end): array
    {
        $path = [$end];
        $current = $end;
        $guard = 0;
        while ($current !== $start && isset($previous[$current]) && $guard++ < 1000) {
            $current = $previous[$current];
            array_unshift($path, $current);
        }
        return $path;
    }
}
