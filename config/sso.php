<?php

declare(strict_types=1);

return [
    // Domain SSO sebagaimana pada proyek contoh; tanpa slash di akhir.
    'base_url' => env('DOMAIN_SSO', ''),
    // Nama properti token pada data JSON /api/send-jwt.php (GET_JWT_NAME di contoh).
    'token_field' => env('GET_JWT_NAME', 'jwt_token'),
    // Halaman login di domain SSO. Kosong berarti root DOMAIN_SSO.
    'login_url' => env('SSO_LOGIN_URL', ''),
];
