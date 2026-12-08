<?php
declare(strict_types=1);

namespace App\Core;

use App\Models\User;

final class Auth
{
    private static ?array $user = null;

    public static function user(): ?array
    {
        if (self::$user !== null) {
            return self::$user;
        }

        $id = Session::get('user_id');
        if (!$id) {
            return null;
        }

        self::$user = User::find((int) $id);
        return self::$user;
    }

    public static function check(): bool
    {
        return self::user() !== null;
    }

    public static function id(): ?int
    {
        return self::user()['id'] ?? null;
    }

    public static function role(): ?string
    {
        return self::user()['role_name'] ?? null;
    }

    public static function login(array $user): void
    {
        Session::regenerate();
        Session::set('user_id', (int) $user['id']);
        self::$user = $user;
    }

    public static function logout(): void
    {
        self::$user = null;
        Session::destroy();
    }

    public static function requireRole(string $role): void
    {
        if (!self::check()) {
            Session::flash('error', 'Silakan login terlebih dahulu.');
            Response::redirect('login');
        }
        if (self::role() !== $role) {
            Response::abort(403, 'Anda tidak memiliki akses ke halaman ini.');
        }
    }
}
