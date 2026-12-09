<?php
declare(strict_types=1);

namespace App\Core;

final class Response
{
    public static function redirect(string $route, array $params = []): never
    {
        $url = 'index.php?route=' . urlencode($route);
        foreach ($params as $key => $value) {
            $url .= '&' . rawurlencode((string) $key) . '=' . rawurlencode((string) $value);
        }
        header('Location: ' . $url);
        exit;
    }

    public static function json(array $data, int $status = 200): never
    {
        http_response_code($status);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        exit;
    }

    public static function abort(int $status, string $message): never
    {
        http_response_code($status);
        header('Content-Type: text/html; charset=utf-8');
        echo '<!doctype html><html lang="id"><meta charset="utf-8">'
            . '<title>SOSLINK — Error ' . $status . '</title>'
            . '<body style="font-family:Geist,system-ui,-apple-system,sans-serif;background:#F6F5F1;color:#111318;padding:3rem">'
            . '<h1 style="color:#B93840">' . $status . '</h1><p>' . htmlspecialchars($message, ENT_QUOTES, 'UTF-8') . '</p>'
            . '<a href="index.php?route=home">Kembali ke beranda</a></body></html>';
        exit;
    }
}
