<?php
declare(strict_types=1);

namespace App\DataStructures;

/** Stack (LIFO) untuk riwayat aktivitas admin dan mekanisme undo. */
final class Stack
{
    private array $items = [];

    public function push(mixed $item): void
    {
        $this->items[] = $item;
    }

    public function pop(): mixed
    {
        if ($this->isEmpty()) {
            return null;
        }
        return array_pop($this->items);
    }

    public function peek(): mixed
    {
        if ($this->isEmpty()) {
            return null;
        }
        return $this->items[count($this->items) - 1];
    }

    public function isEmpty(): bool
    {
        return $this->items === [];
    }

    public function count(): int
    {
        return count($this->items);
    }

    /** Urutan tampilan: item teratas lebih dulu. */
    public function toArray(): array
    {
        return array_reverse($this->items);
    }
}
