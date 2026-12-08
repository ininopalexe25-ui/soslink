<?php
declare(strict_types=1);

namespace App\DataStructures;

/** Single linked list untuk daftar kontak/layanan yang dinamis. */
final class LinkedList
{
    private ?Node $head = null;
    private int $count = 0;

    public function prepend(mixed $value): void
    {
        $this->head = new Node($value, $this->head);
        $this->count++;
    }

    public function append(mixed $value): void
    {
        $node = new Node($value);
        if ($this->head === null) {
            $this->head = $node;
            $this->count++;
            return;
        }
        $current = $this->head;
        while ($current->next !== null) {
            $current = $current->next;
        }
        $current->next = $node;
        $this->count++;
    }

    public function removeWhere(callable $predicate): bool
    {
        if ($this->head === null) {
            return false;
        }
        if ($predicate($this->head->value)) {
            $this->head = $this->head->next;
            $this->count--;
            return true;
        }
        $previous = $this->head;
        while ($previous->next !== null) {
            if ($predicate($previous->next->value)) {
                $previous->next = $previous->next->next;
                $this->count--;
                return true;
            }
            $previous = $previous->next;
        }
        return false;
    }

    public function find(callable $predicate): mixed
    {
        $current = $this->head;
        while ($current !== null) {
            if ($predicate($current->value)) {
                return $current->value;
            }
            $current = $current->next;
        }
        return null;
    }

    public function toArray(): array
    {
        $result = [];
        $current = $this->head;
        while ($current !== null) {
            $result[] = $current->value;
            $current = $current->next;
        }
        return $result;
    }

    public function isEmpty(): bool
    {
        return $this->head === null;
    }

    public function count(): int
    {
        return $this->count;
    }
}
