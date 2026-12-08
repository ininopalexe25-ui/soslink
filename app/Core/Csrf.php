<?php
declare(strict_types=1);

namespace App\Core;

final class Csrf
{
    public static function token(): string
    {
        $token = Session::get('csrf_token');
        if (!is_string($token) || $token === '') {
            $token = bin2hex(random_bytes(32));
            Session::set('csrf_token', $token);
        }
        return $token;
    }

    public static function field(): string
    {
        return '<input type="hidden" name="csrf_token" value="' . e(self::token()) . '">';
    }

    public static function validate(): void
    {
        $sent = Request::post('csrf_token', '');
        if (!is_string($sent) || !hash_equals(self::token(), $sent)) {
            Session::flash('error', 'Token keamanan tidak valid. Silakan coba lagi.');
            Response::redirect(self::fallbackRoute());
        }
    }

    /** Rute tujuan saat validasi gagal (rute aksi POST tidak bisa dibuka via GET). */
    private static function fallbackRoute(): string
    {
        $route = (string) Request::get('route', 'home');
        $map = [
            'login/store' => 'login',
            'login/admin/store' => 'login/admin',
            'register/store' => 'register',
            'report/store' => 'report',
            'map/route' => 'map',
            'logout' => 'home',
            'user/contacts/store' => 'user/contacts',
            'user/contacts/delete' => 'user/contacts',
            'user/saved/add' => 'user/saved',
            'user/saved/delete' => 'user/saved',
            'user/favorite/toggle' => 'services',
            'user/profile/store' => 'user/profile',
            'admin/queue/dequeue' => 'admin/queue',
            'admin/report/status' => 'admin/report/detail',
            'admin/service/store' => 'admin/services',
            'admin/service/delete' => 'admin/services',
            'admin/category/store' => 'admin/services',
            'admin/category/delete' => 'admin/services',
            'admin/region/store' => 'admin/locations',
            'admin/region/delete' => 'admin/locations',
            'admin/location/store' => 'admin/locations',
            'admin/location/delete' => 'admin/locations',
            'admin/edge/store' => 'admin/route',
            'admin/user/role' => 'admin/users',
            'admin/user/active' => 'admin/users',
            'admin/undo' => 'admin/activity',
            'admin/settings/store' => 'admin/settings',
        ];
        return $map[$route] ?? 'home';
    }
}
