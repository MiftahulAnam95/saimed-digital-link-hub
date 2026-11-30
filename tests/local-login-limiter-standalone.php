<?php

declare(strict_types=1);

require __DIR__.'/../app/Services/AdminCredentials.php';
require __DIR__.'/../app/Services/LocalLoginLimiter.php';
use App\Services\AdminCredentials;
use App\Services\LocalLoginLimiter;
function expect_limiter(bool $condition, string $why): void { if (!$condition) throw new RuntimeException($why); }
$path = tempnam(sys_get_temp_dir(), 'saimed-local-');
$credentials = AdminCredentials::fromArray(['username'=>'admin','password_hash'=>password_hash('password-untuk-uji-saja', PASSWORD_DEFAULT)]);
try {
    $limiter = new LocalLoginLimiter($path);
    expect_limiter($limiter->attempt($credentials, 'admin', 'password-untuk-uji-saja', 'invalid') === 'unavailable', 'IP tidak valid');
    for ($i = 0; $i < 5; $i++) expect_limiter($limiter->attempt($credentials, 'admin', 'salah', '192.0.2.1') === 'invalid', 'Password salah');
    expect_limiter($limiter->attempt($credentials, 'admin', 'password-untuk-uji-saja', '192.0.2.1') === 'blocked', 'Batas per IP');
    expect_limiter($limiter->attempt($credentials, 'admin', 'password-untuk-uji-saja', '192.0.2.2') === 'success', 'Login valid');
    file_put_contents($path, json_encode(['all'=>array_fill(0, 50, time()), 'ips'=>[]]));
    expect_limiter($limiter->attempt($credentials, 'admin', 'password-untuk-uji-saja', '192.0.2.2') === 'blocked', 'Batas global');
    file_put_contents($path, 'malformed');
    expect_limiter($limiter->attempt($credentials, 'admin', 'password-untuk-uji-saja', '192.0.2.2') === 'unavailable', 'File rusak');
    expect_limiter((new LocalLoginLimiter($path.'/no'))->attempt($credentials, 'admin', 'password-untuk-uji-saja', '192.0.2.2') === 'unavailable', 'File tidak bisa ditulis');
} finally { @unlink($path); }
echo "Tes batas percobaan login berhasil.\n";
