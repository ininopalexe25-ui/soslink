<?php
declare(strict_types=1);

// Fallback penyaji file statis di public/ bila tidak dilayani langsung oleh CDN Vercel
$uriPath = (string) parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH);
if (preg_match('#^/(assets/.+|favicon\.(?:ico|svg))$#', $uriPath) === 1) {
    $publicRoot = realpath(__DIR__ . '/../public');
    $candidate = $publicRoot !== false ? realpath($publicRoot . $uriPath) : false;
    if (
        $publicRoot !== false
        && $candidate !== false
        && str_starts_with($candidate, $publicRoot . DIRECTORY_SEPARATOR)
        && is_file($candidate)
    ) {
        $ext = strtolower(pathinfo($candidate, PATHINFO_EXTENSION));
        if ($ext !== 'php') {
            $mimeTypes = [
                'css' => 'text/css; charset=UTF-8',
                'js' => 'application/javascript; charset=UTF-8',
                'svg' => 'image/svg+xml',
                'ico' => 'image/x-icon',
                'png' => 'image/png',
                'jpg' => 'image/jpeg',
                'jpeg' => 'image/jpeg',
                'webp' => 'image/webp',
                'woff2' => 'font/woff2',
                'woff' => 'font/woff',
                'json' => 'application/json; charset=UTF-8',
            ];
            header('Content-Type: ' . ($mimeTypes[$ext] ?? 'application/octet-stream'));
            header('Cache-Control: public, max-age=3600');
            readfile($candidate);
            exit;
        }
    }
}

require __DIR__ . '/../public/index.php';
