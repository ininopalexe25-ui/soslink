<?php
declare(strict_types=1);

namespace App\DataStructures;

/** Simpul untuk Linked List. */
final class Node
{
    public mixed $value;
    public ?Node $next;

    public function __construct(mixed $value, ?Node $next = null)
    {
        $this->value = $value;
        $this->next = $next;
    }
}
