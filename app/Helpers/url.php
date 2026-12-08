<?php
declare(strict_types=1);

if (!function_exists('url')) {
    function url(string $route = 'home', array $params = []): string
    {
        $url = 'index.php?route=' . urlencode($route);
        foreach ($params as $key => $value) {
            $url .= '&' . rawurlencode((string) $key) . '=' . rawurlencode((string) $value);
        }
        return $url;
    }
}

if (!function_exists('asset')) {
    function asset(string $path): string
    {
        return 'assets/' . ltrim($path, '/');
    }
}
