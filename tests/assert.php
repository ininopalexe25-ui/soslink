<?php
declare(strict_types=1);

if (!function_exists('check')) {
    function check(bool $condition, string $message): void
    {
        echo ($condition ? '[OK]   ' : '[GAGAL] ') . $message . PHP_EOL;
        if (!$condition) {
            exit(1);
        }
    }
}
