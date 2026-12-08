<?php

declare(strict_types=1);
require __DIR__.'/../app/Support/dashboard-data.php';
require __DIR__.'/../app/Support/dashboard-chart.php';
function h(mixed $value): string { return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8'); }
function public_path(string $path): string { return __DIR__.'/../public/'.$path; }
function avatar(bool $small = false): void { echo '<span>avatar</span>'; }
function token_input(): void {}
function app(string $class): object { return new class { public function forIp(mixed $ip): ?string { return null; } }; }
function check_ip_view(bool $condition, string $message): void { if (!$condition) throw new RuntimeException($message); }
$tab = 'activity'; $days = '7'; $periodLabel = '7 hari terakhir'; $notice = ''; $dbError = false;
$allLinks = []; $daily = []; $devices = []; $browsers = []; $views = 0; $clicks = 0; $visitors = []; $events = [];
$clicksByIp = ['groups' => [['ip' => '192.0.2.1', 'total' => 2, 'links' => [['label' => '<script>alert(1)</script>', 'count' => 2]]]], 'missing_ip_clicks' => 1];
ob_start(); require __DIR__.'/../resources/views/admin-dashboard.php'; $html = ob_get_clean();
check_ip_view(str_contains($html, 'Klik Tautan per IP') && str_contains($html, '192.0.2.1') && str_contains($html, '2 klik'), 'Ringkasan tidak tampil');
check_ip_view(str_contains($html, '&lt;script&gt;alert(1)&lt;/script&gt;') && !str_contains($html, '<script>alert(1)</script>'), 'Label harus di-escape');
check_ip_view(str_contains($html, '1 klik tanpa IP valid') && str_contains($html, 'Log Aktivitas Pengunjung'), 'Peringatan dan log harus tampil');
$clicksByIp = ['groups' => [], 'missing_ip_clicks' => 0];
ob_start(); require __DIR__.'/../resources/views/admin-dashboard.php'; $html = ob_get_clean();
check_ip_view(str_contains($html, 'Belum ada klik dengan alamat IP') && !str_contains($html, 'id="ip-click-table"'), 'Tampilan kosong salah');
echo "Tes tampilan ringkasan klik per IP berhasil.\n";
