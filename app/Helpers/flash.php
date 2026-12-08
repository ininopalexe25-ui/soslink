<?php
declare(strict_types=1);

if (!function_exists('flash_messages')) {
    function flash_messages(): array
    {
        return $GLOBALS['soslink_flash'] ?? [];
    }
}
