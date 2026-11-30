<?php

declare(strict_types=1);
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
fwrite(STDERR, "Masukkan password baru (16–72 byte; input terlihat di terminal): ");
$password = fgets(STDIN);
if ($password === false) { fwrite(STDERR, "Input tidak tersedia.\n"); exit(1); }
$password = rtrim($password, "\r\n");
if (strlen($password) < 16 || strlen($password) > 72 || str_contains($password, "\0")) { fwrite(STDERR, "Password harus 16–72 byte dan tanpa NUL.\n"); exit(1); }
$hash = password_hash($password, PASSWORD_DEFAULT);
if (!is_string($hash)) { fwrite(STDERR, "Gagal membuat hash.\n"); exit(1); }
echo "Tempel hash ini ke config/admin-local.php, jangan bagikan:\n", $hash, "\n";
