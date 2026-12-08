<?php
declare(strict_types=1);

namespace App\DataStructures;

/** Queue dengan prioritas: priority terkecil dilayani lebih dulu, FIFO untuk prioritas sama. */
final class Queue
{
    private array $items = [];
    private int $sequence = 0;

    public function enqueue(mixed $item, int $priority = 5): void
    {
        $this->items[] = [
            'item' => $item,
            'priority' => $priority,
            'sequence' => $this->sequence++,
        ];
        usort($this->items, static function (array $a, array $b): int {
            return ($a['priority'] <=> $b['priority']) ?: ($a['sequence'] <=> $b['sequence']);
        });
    }

    public function dequeue(): mixed
    {
        if ($this->isEmpty()) {
            return null;
        }
        $first = array_shift($this->items);
        return $first['item'];
    }

    public function peek(): mixed
    {
        if ($this->isEmpty()) {
            return null;
        }
        return $this->items[0]['item'];
    }

    public function isEmpty(): bool
    {
        return $this->items === [];
    }

    public function count(): int
    {
        return count($this->items);
    }

    public function toArray(): array
    {
        return array_map(static fn(array $entry): mixed => $entry['item'], $this->items);
    }
}
