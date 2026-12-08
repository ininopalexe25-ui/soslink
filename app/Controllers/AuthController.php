<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Controller;
use App\Core\Csrf;
use App\Core\Request;
use App\Core\Session;
use App\Core\Validator;
use App\Models\User;

final class AuthController extends Controller
{
    private function loginFormFor(string $mode): void
    {
        if (Auth::check()) {
            $this->redirect(Auth::role() === 'admin' ? 'admin/overview' : 'user/dashboard');
        }
        $this->view('guest/login', [
            'title' => $mode === 'admin' ? 'Masuk Admin' : 'Masuk',
            'mode' => $mode,
        ]);
    }

    public function loginForm(): void
    {
        $this->loginFormFor('user');
    }

    public function adminLoginForm(): void
    {
        $this->loginFormFor('admin');
    }

    public function login(): void
    {
        Csrf::validate();
        $email = Request::input('email');
        $password = (string) Request::post('password', '');
        $key = $this->throttleKey('user', (string) $email);

        $locked = $this->lockMessage($key);
        if ($locked !== null) {
            Session::flash('error', $locked);
            $this->redirect('login');
        }

        $errors = Validator::validate(['email' => $email], ['email' => 'required|email']);
        if ($errors !== [] || $password === '') {
            $message = $errors !== [] ? reset($errors) : 'Password wajib diisi.';
            Session::flash('error', $this->recordFailure($key, $message));
            Session::set('_old', ['email' => $email]);
            $this->redirect('login');
        }

        $user = User::findByEmail((string) $email);
        $valid = $user !== null
            && $user['role_name'] === 'user'
            && password_verify($password, $user['password_hash']);

        if (!$valid) {
            Session::flash('error', $this->recordFailure($key, 'Email atau password salah.'));
            Session::set('_old', ['email' => $email]);
            $this->redirect('login');
        }

        if ((int) $user['is_active'] !== 1) {
            Session::flash('error', 'Akun Anda tidak aktif. Hubungi administrator.');
            $this->redirect('login');
        }

        $this->clearFailures($key);
        Auth::login($user);
        Session::flash('success', 'Selamat datang kembali, ' . $user['name'] . '.');
        $this->redirect('user/dashboard');
    }

    public function adminLogin(): void
    {
        Csrf::validate();
        $key = $this->throttleKey('admin', 'server-account');

        $locked = $this->lockMessage($key);
        if ($locked !== null) {
            Session::flash('error', $locked);
            $this->redirect('login/admin');
        }

        $app = $GLOBALS['app'] ?? [];
        $adminEmail = trim((string) ($app['admin_email'] ?? ''));
        $password = (string) Request::post('password', '');

        $user = $adminEmail !== '' ? User::findByEmail($adminEmail) : null;
        $valid = $user !== null
            && $user['role_name'] === 'admin'
            && $password !== ''
            && password_verify($password, $user['password_hash']);

        if (!$valid) {
            Session::flash('error', $this->recordFailure($key, 'Password admin salah.'));
            $this->redirect('login/admin');
        }

        if ((int) $user['is_active'] !== 1) {
            Session::flash('error', 'Akun admin tidak aktif. Hubungi administrator sistem.');
            $this->redirect('login/admin');
        }

        $this->clearFailures($key);
        Auth::login($user);
        Session::flash('success', 'Selamat datang, Administrator.');
        $this->redirect('admin/overview');
    }

    public function registerForm(): void
    {
        if (Auth::check()) {
            $this->redirect(Auth::role() === 'admin' ? 'admin/overview' : 'user/dashboard');
        }
        $this->view('guest/register', ['title' => 'Daftar']);
    }

    public function register(): void
    {
        Csrf::validate();
        $data = [
            'name' => Request::input('name'),
            'email' => Request::input('email'),
            'phone' => Request::input('phone'),
            'password' => (string) Request::post('password', ''),
            'password_confirmation' => (string) Request::post('password_confirmation', ''),
        ];

        $errors = Validator::validate($data, [
            'name' => 'required|min:3|max:100',
            'email' => 'required|email',
            'password' => 'required|min:6',
            'password_confirmation' => 'required|same:password',
        ]);
        if ($errors !== []) {
            Session::flash('error', reset($errors));
            unset($data['password'], $data['password_confirmation']);
            Session::set('_old', $data);
            $this->redirect('register');
        }

        if (User::findByEmail($data['email']) !== null) {
            Session::flash('error', 'Email sudah terdaftar. Silakan masuk.');
            unset($data['password'], $data['password_confirmation']);
            Session::set('_old', $data);
            $this->redirect('register');
        }

        User::create($data);
        Session::flash('success', 'Pendaftaran berhasil. Silakan masuk.');
        $this->redirect('login');
    }

    public function logout(): void
    {
        Csrf::validate();
        Auth::logout();
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        Session::regenerate();
        Session::flash('success', 'Anda telah keluar.');
        $this->redirect('home');
    }

    private function throttleKey(string $kind, string $identity): string
    {
        $remote = (string) ($_SERVER['REMOTE_ADDR'] ?? 'local');
        return $kind . ':' . hash('sha256', strtolower($identity) . '|' . $remote);
    }

    private function lockMessage(string $key): ?string
    {
        $all = Session::get('_login_throttle', []);
        $entry = is_array($all) ? ($all[$key] ?? null) : null;
        if (!is_array($entry) || empty($entry['locked_until'])) {
            return null;
        }

        $remaining = (int) $entry['locked_until'] - time();
        if ($remaining <= 0) {
            unset($all[$key]);
            Session::set('_login_throttle', $all);
            return null;
        }

        $minutes = max(1, (int) ceil($remaining / 60));
        return 'Terlalu banyak percobaan masuk. Silakan coba lagi dalam ' . $minutes . ' menit.';
    }

    private function recordFailure(string $key, string $defaultMessage): string
    {
        $app = $GLOBALS['app'] ?? [];
        $max = max(1, (int) ($app['login']['max_attempts'] ?? 5));
        $minutes = max(1, (int) ($app['login']['lock_minutes'] ?? 15));

        $all = Session::get('_login_throttle', []);
        if (!is_array($all)) {
            $all = [];
        }
        $entry = is_array($all[$key] ?? null) ? $all[$key] : ['count' => 0, 'locked_until' => 0];
        $entry['count'] = (int) ($entry['count'] ?? 0) + 1;
        $entry['locked_until'] = 0;

        if ($entry['count'] >= $max) {
            $entry['locked_until'] = time() + ($minutes * 60);
            $all[$key] = $entry;
            Session::set('_login_throttle', $all);
            return 'Terlalu banyak percobaan masuk. Silakan coba lagi dalam ' . $minutes . ' menit.';
        }

        $all[$key] = $entry;
        Session::set('_login_throttle', $all);
        $left = $max - $entry['count'];
        return $defaultMessage . ' Sisa percobaan: ' . $left . '.';
    }

    private function clearFailures(string $key): void
    {
        $all = Session::get('_login_throttle', []);
        if (is_array($all)) {
            unset($all[$key]);
            Session::set('_login_throttle', $all);
        }
    }
}
