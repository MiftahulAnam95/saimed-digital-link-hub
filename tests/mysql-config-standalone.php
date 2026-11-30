<?php

declare(strict_types=1);

require __DIR__.'/../app/Services/MySqlConfig.php';
use App\Services\MySqlConfig;
function check_mysql_config(bool $condition): void { if (!$condition) throw new RuntimeException('Pengujian konfigurasi gagal.'); }
$defaults = MySqlConfig::normalize([]);
check_mysql_config($defaults['database'] === 'test_link_saimed' && $defaults['port'] === 3306);
$config = MySqlConfig::normalize(['url'=>'mysql://user:p%40ss@db.example:3307/db_name', 'database'=>'ignored']);
check_mysql_config($config['host'] === 'db.example' && $config['port'] === 3307 && $config['database'] === 'db_name' && $config['password'] === 'p@ss');
foreach ([['host'=>'bad host'],['port'=>'0'],['port'=>'65536'],['database'=>'a/b'],['url'=>'postgres://x/y'],['url'=>'mysql://x/'],['url'=>'mysql://x/db?ssl=1'],['url'=>'mysql://x/db#frag'],['username'=>[]]] as $bad) {
    try { MySqlConfig::normalize($bad); throw new RuntimeException('Konfigurasi berbahaya diterima.'); }
    catch (InvalidArgumentException $expected) {}
}
echo "Tes konfigurasi MySQLi Laravel berhasil.\n";
