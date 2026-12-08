<?php
declare(strict_types=1);

namespace App\Core;

final class Router
{
    public static function dispatch(array $routes): void
    {
        $route = (string) Request::get('route', 'home');
        $definition = $routes[$route] ?? null;

        if ($definition === null) {
            Response::abort(404, 'Halaman yang diminta tidak ditemukan.');
        }

        if (Request::method() !== $definition['http']) {
            Response::abort(405, 'Metode request tidak diizinkan untuk halaman ini.');
        }

        if ($definition['auth'] && !Auth::check()) {
            Session::flash('error', 'Autentikasi diperlukan untuk membuka halaman ini. Silakan masuk terlebih dahulu.');
            Response::redirect('login');
        }

        if ($definition['role'] !== null && Auth::role() !== $definition['role']) {
            Response::abort(403, 'Anda tidak memiliki akses ke halaman ini.');
        }

        $controllerClass = $definition['controller'];
        $method = $definition['method'];

        if (!class_exists($controllerClass) || !method_exists($controllerClass, $method)) {
            Response::abort(500, 'Controller tidak ditemukan: ' . $controllerClass . '::' . $method);
        }

        try {
            $controller = new $controllerClass();
            $controller->{$method}();
        } catch (\Throwable $e) {
            if (ini_get('display_errors')) {
                Response::abort(500, 'Terjadi kesalahan: ' . $e->getMessage());
            }
            Response::abort(500, 'Terjadi kesalahan pada server.');
        }
    }
}
