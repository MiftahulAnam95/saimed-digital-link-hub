<?php

declare(strict_types=1);
require __DIR__.'/../app/Support/dashboard-data.php';
require __DIR__.'/../app/Support/links.php';
require __DIR__.'/../app/Support/dashboard-export.php';
function check_export(bool $ok, string $message): void { if (!$ok) throw new RuntimeException($message); }
$event = ['id' => 1, 'event_type' => 'link_click', 'link_key' => 'shop', 'target_label' => '=formula', 'ip_address' => '192.0.2.1', 'created_at' => '2026-01-01 00:00:00', 'device' => 'Mobile', 'latitude' => '-6.2', 'longitude' => '106.8'];
$links = [['key' => 'shop', 'title' => '=formula', 'url' => 'https://example.test', 'icon' => 'link', 'is_active' => '1', 'featured' => '0']];
$groups = dashboard_clicks_by_link([$event, $event + ['is_demo' => 1]], $links);
$link = reset($groups); $ip = reset($link['ips']);
$data = ['allLinks' => $links, 'events' => array_fill(0, 55, $event), 'clicksByLink' => $groups, 'selectedLink' => null, 'selectedIp' => null, 'views' => 3, 'clicks' => 1, 'visitors' => ['a' => true], 'daily' => ['2026-01-01' => ['views' => 3, 'clicks' => 1]], 'devices' => ['Mobile' => 3], 'performance' => [['title' => 'Toko', 'count' => 1]], 'browsers' => ['Chrome' => 3]];
$country = static fn ($ip) => $ip === '192.0.2.1' ? 'Negara Uji' : null;
$r = dashboard_export_report('links', $data, $country);
check_export($r['headers'] === ['Nama Tautan', 'URL Tujuan', 'Urutan', 'Status', 'Unggulan'] && $r['rows'][0][3] === 'Aktif' && $r['rows'][0][4] === 'Tidak', 'Ekspor tautan harus mengikuti kolom tabel');
$r = dashboard_export_report('activity-log', $data, $country);
check_export(count($r['rows']) === 55 && $r['rows'][0][0] === '01 Jan 2026 07:00' && $r['rows'][0][1] === 'Klik tautan' && $r['rows'][0][4] === '192.0.2.1' && $r['rows'][0][5] === 'Negara Uji' && str_contains($r['rows'][0][6], 'google.com/maps'), 'Ekspor log harus mencakup seluruh event beserta WIB, IP, negara dan lokasi');
$r = dashboard_export_report('activity', $data, $country);
check_export($r['name'] === 'klik-tautan' && $r['rows'][0] === ['=formula', 'https://example.test', 1], 'Ekspor daftar tautan tidak sesuai');
$data['selectedLink'] = $link;
$r = dashboard_export_report('activity', $data, $country);
check_export($r['name'] === 'daftar-ip' && $r['rows'][0] === ['=formula', '192.0.2.1', 1], 'Ekspor daftar IP tidak sesuai');
$data['selectedIp'] = $ip;
$r = dashboard_export_report('activity', $data, $country);
check_export($r['name'] === 'riwayat-klik-ip' && $r['rows'][0][3] === '01 Jan 2026 07:00:00' && $r['rows'][0][4] === 'Negara Uji' && str_contains($r['rows'][0][5], 'google.com/maps'), 'Ekspor riwayat IP tidak sesuai');
$r = dashboard_export_report('overview', $data, $country);
check_export(end($r['rows'])[2] === 'Klik tautan', 'Aktivitas terbaru dalam ekspor ringkasan harus diterjemahkan');
check_export($r['name'] === 'ringkasan' && $r['rows'][0][2] === 3 && $r['rows'][1][2] === 1 && $r['rows'][4] === ['Aktivitas Harian (WIB)', '2026-01-01', 3, 1], 'Ekspor ringkasan tidak sesuai');
check_export(dashboard_csv_cell('=formula') === "'=formula" && dashboard_csv_cell("\t@formula") === "'\t@formula", 'CSV harus melindungi formula');
echo "Tes ekspor sesuai tab berhasil.\n";
