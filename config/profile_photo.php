<?php

declare(strict_types=1);

// Koneksi read-only terpisah ke database pengguna SSO, opsional.
return [
    'host' => env('PROFILE_DB_HOST', '127.0.0.1'),
    'port' => env('PROFILE_DB_PORT', '3306'),
    'database' => env('PROFILE_DB_DATABASE', ''),
    'username' => env('PROFILE_DB_USERNAME', ''),
    'password' => env('PROFILE_DB_PASSWORD', ''),
    // URL direktori publik foto di aplikasi user account, tanpa nama file.
    'base_url' => env('PROFILE_PHOTO_BASE_URL', ''),
];
