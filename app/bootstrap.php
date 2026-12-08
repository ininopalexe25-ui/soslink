<?php
declare(strict_types=1);

define('BASE_PATH', dirname(__DIR__));
define('APP_PATH', BASE_PATH . '/app');
define('VIEW_PATH', APP_PATH . '/Views');
define('CONFIG_PATH', BASE_PATH . '/config');

$envFile = BASE_PATH . '/.env';
if (is_file($envFile) && is_readable($envFile)) {
    foreach (file($envFile, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) ?: [] as $line) {
        $trimmed = trim($line);
        if ($trimmed === '' || str_starts_with($trimmed, '#') || !str_contains($trimmed, '=')) {
            continue;
        }
        [$envKey, $envVal] = explode('=', $trimmed, 2);
        $envKey = trim($envKey);
        if (str_starts_with($envKey, 'export ')) {
            $envKey = trim(substr($envKey, 7));
        }
        if ($envKey === '' || getenv($envKey) !== false) {
            continue;
        }
        $envVal = trim($envVal);
        if (strlen($envVal) >= 2) {
            $first = $envVal[0];
            $last = $envVal[strlen($envVal) - 1];
            if (($first === '"' && $last === '"') || ($first === "'" && $last === "'")) {
                $envVal = substr($envVal, 1, -1);
            }
        }
        putenv($envKey . '=' . $envVal);
        $_ENV[$envKey] = $envVal;
        $_SERVER[$envKey] = $envVal;
    }
}

$app = require CONFIG_PATH . '/app.php';
$dbConfig = require CONFIG_PATH . '/database.php';
$routes = require CONFIG_PATH . '/routes.php';

date_default_timezone_set($app['timezone']);
error_reporting(E_ALL);
ini_set('display_errors', getenv('APP_ENV') === 'production' ? '0' : '1');

spl_autoload_register(static function (string $class) use ($dbConfig): void {
    $prefix = 'App\\';
    if (strncmp($class, $prefix, strlen($prefix)) !== 0) {
        return;
    }
    $relative = substr($class, strlen($prefix));
    $file = APP_PATH . '/' . str_replace('\\', '/', $relative) . '.php';
    if (is_file($file)) {
        require $file;
    }
});

foreach (glob(APP_PATH . '/Helpers/*.php') ?: [] as $helper) {
    require $helper;
}

if (PHP_SAPI !== 'cli') {
    $isHttps = (!empty($_SERVER['HTTPS']) && strtolower((string) $_SERVER['HTTPS']) !== 'off')
        || strtolower((string) ($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '')) === 'https'
        || getenv('VERCEL') !== false;

    session_set_cookie_params([
        'lifetime' => 0,
        'path' => '/',
        'domain' => '',
        'secure' => $isHttps,
        'httponly' => true,
        'samesite' => 'Lax',
    ]);

    $useDbSession = getenv('VERCEL') !== false
        || strtolower((string) (getenv('SESSION_DRIVER') ?: '')) === 'database';
    if ($useDbSession && session_status() === PHP_SESSION_NONE) {
        session_set_save_handler(new \App\Core\DbSessionHandler(), true);
    }

    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }
}
