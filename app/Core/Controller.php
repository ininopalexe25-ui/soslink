<?php
declare(strict_types=1);

namespace App\Core;

abstract class Controller
{
    protected function view(string $view, array $data = [], string $layout = 'main'): void
    {
        $data['title'] = $data['title'] ?? 'SOSLINK';
        $data['app'] = $data['app'] ?? ($GLOBALS['app'] ?? []);
        $data['csrfField'] = Csrf::field();
        $data['flashes'] = Session::consumeFlash();
        $GLOBALS['soslink_flash'] = $data['flashes'];
        $data['currentUser'] = \App\Core\Auth::user();
        $data['currentRoute'] = Request::get('route', 'home');

        extract($data, EXTR_SKIP);

        ob_start();
        require VIEW_PATH . '/' . $view . '.php';
        $content = ob_get_clean();

        require VIEW_PATH . '/layouts/' . $layout . '.php';
    }

    /** Layout shell untuk halaman yang memerlukan login. */
    protected function appLayout(): string
    {
        $role = Auth::user()['role_name'] ?? null;
        return $role === 'admin' ? 'admin' : 'user';
    }

    protected function redirect(string $route, array $params = []): never
    {
        Response::redirect($route, $params);
    }

    protected function json(array $data, int $status = 200): never
    {
        Response::json($data, $status);
    }
}
