<?php
declare(strict_types=1);

/*
 * Konfigurasi database SOSLINK (mendukung Supabase PostgreSQL & MySQL/MariaDB lokal).
 * Prioritas:
 * 1. Environment variable DATABASE_URL (atau SUPABASE_DB_URL) — format URI Supabase/PostgreSQL atau MySQL.
 * 2. Environment variables terpisah: DB_DRIVER, DB_HOST, DB_PORT, DB_NAME, DB_USER, DB_PASS, DB_SSLMODE.
 * 3. Fallback default ke MySQL/MariaDB lokal (127.0.0.1:3306, db soslink).
 */

$url = getenv('DATABASE_URL');
if ($url === false || trim((string) $url) === '') {
    $url = getenv('SUPABASE_DB_URL');
}

if (is_string($url) && trim($url) !== '') {
    $parts = parse_url(trim($url));
    if ($parts !== false && isset($parts['scheme'])) {
        $scheme = strtolower((string) $parts['scheme']);
        $driver = in_array($scheme, ['postgres', 'postgresql', 'pgsql'], true) ? 'pgsql' : 'mysql';
        $isPgsql = $driver === 'pgsql';

        $query = [];
        if (!empty($parts['query'])) {
            parse_str($parts['query'], $query);
        }

        $port = isset($parts['port']) ? (int) $parts['port'] : ($isPgsql ? 5432 : 3306);
        $sslmode = isset($query['sslmode']) && is_string($query['sslmode']) && $query['sslmode'] !== ''
            ? $query['sslmode']
            : (getenv('DB_SSLMODE') ?: 'require');

        $emulateEnv = getenv('DB_EMULATE_PREPARES');
        if ($emulateEnv !== false && $emulateEnv !== '') {
            $emulatePrepares = in_array(strtolower((string) $emulateEnv), ['1', 'true', 'yes', 'on'], true);
        } else {
            // Supabase Transaction Pooler (PgBouncer port 6543) memerlukan emulated prepares
            $emulatePrepares = $isPgsql && $port === 6543;
        }

        return [
            'driver' => $driver,
            'host' => (string) ($parts['host'] ?? '127.0.0.1'),
            'port' => $port,
            'dbname' => ltrim((string) ($parts['path'] ?? ''), '/') ?: ($isPgsql ? 'postgres' : 'soslink'),
            'user' => isset($parts['user']) ? rawurldecode((string) $parts['user']) : ($isPgsql ? 'postgres' : 'root'),
            'pass' => isset($parts['pass']) ? rawurldecode((string) $parts['pass']) : '',
            'charset' => (string) (getenv('DB_CHARSET') ?: 'utf8mb4'),
            'sslmode' => $sslmode,
            'emulate_prepares' => $emulatePrepares,
        ];
    }
}

$rawDriver = strtolower((string) (getenv('DB_DRIVER') ?: 'mysql'));
$driver = in_array($rawDriver, ['postgres', 'postgresql', 'pgsql'], true) ? 'pgsql' : 'mysql';
$isPgsql = $driver === 'pgsql';

$port = (int) (getenv('DB_PORT') ?: ($isPgsql ? 5432 : 3306));
$emulateEnv = getenv('DB_EMULATE_PREPARES');
if ($emulateEnv !== false && $emulateEnv !== '') {
    $emulatePrepares = in_array(strtolower((string) $emulateEnv), ['1', 'true', 'yes', 'on'], true);
} else {
    $emulatePrepares = $isPgsql && $port === 6543;
}

return [
    'driver' => $driver,
    'host' => (string) (getenv('DB_HOST') ?: '127.0.0.1'),
    'port' => $port,
    'dbname' => (string) (getenv('DB_NAME') ?: ($isPgsql ? 'postgres' : 'soslink')),
    'user' => (string) (getenv('DB_USER') ?: ($isPgsql ? 'postgres' : 'root')),
    'pass' => getenv('DB_PASS') !== false ? (string) getenv('DB_PASS') : '',
    'charset' => (string) (getenv('DB_CHARSET') ?: 'utf8mb4'),
    'sslmode' => (string) (getenv('DB_SSLMODE') ?: 'require'),
    'emulate_prepares' => $emulatePrepares,
];
