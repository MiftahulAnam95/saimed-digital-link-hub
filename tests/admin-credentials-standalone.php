<?php

declare(strict_types=1);
require __DIR__.'/../app/Services/AdminCredentials.php';
use App\Services\AdminCredentials;
function check_credentials(bool $condition): void { if (!$condition) throw new RuntimeException('Pengujian kredensial gagal.'); }
check_credentials(AdminCredentials::fromArray([]) === null);
check_credentials(AdminCredentials::fromArray(['username'=>'admin','password_hash'=>'placeholder']) === null);
$hash = password_hash('contoh-password-untuk-tes', PASSWORD_DEFAULT);
$admin = AdminCredentials::fromArray(['username'=>'admin','password_hash'=>$hash]);
check_credentials($admin !== null && $admin->verify('admin', 'contoh-password-untuk-tes'));
check_credentials(!$admin->verify('admin', 'salah') && !$admin->verify('other', 'contoh-password-untuk-tes'));
check_credentials(!$admin->verify('admin', str_repeat('a', 73)) && !$admin->verify([], []));
$changed = AdminCredentials::fromArray(['username'=>'other','password_hash'=>$hash]);
check_credentials($admin->fingerprint() !== $changed->fingerprint());
echo "Tes kredensial lokal Laravel berhasil.\n";
