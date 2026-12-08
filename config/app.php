<?php
declare(strict_types=1);

return [
    'name' => 'SOSLINK',
    'slogan' => 'Help Is Just One Tap Away.',
    'base_url' => getenv('APP_BASE_URL') ?: 'http://127.0.0.1:8000',
    'per_page' => 10,
    'timezone' => 'Asia/Jakarta',

    // Identitas admin ditentukan oleh server, bukan oleh pilihan pada formulir.
    // Password admin tetap disimpan sebagai password_hash di database.
    'admin_email' => getenv('APP_ADMIN_EMAIL') ?: 'admin@soslink.local',
    'login' => [
        'max_attempts' => 5,
        'lock_minutes' => 15,
    ],

    'map' => [
        'lat' => -6.9175,
        'lng' => 107.6191,
        'zoom' => 12,
    ],
];
