<?php

declare(strict_types=1);
require __DIR__.'/../app/Support/analytics.php';
require __DIR__.'/../app/Support/dashboard-data.php';
function check(bool $value, string $message): void { if (!$value) throw new RuntimeException($message); }
$position = ['latitude' => -6.1808218, 'longitude' => 106.9913709];
check(analytics_location(['locationConsent' => true, 'location' => $position]) === $position, 'Lokasi valid ditolak');
check(analytics_location(['location' => $position]) === null, 'Lokasi tanpa persetujuan diterima');
check(analytics_location(['locationConsent' => false, 'location' => $position]) === null, 'Lokasi ditolak tetap tersimpan');
foreach ([['latitude' => 91, 'longitude' => 0], ['latitude' => 0, 'longitude' => 181], ['latitude' => NAN, 'longitude' => 0], ['latitude' => '6', 'longitude' => 100], ['latitude' => 0], []] as $bad) check(analytics_location(['locationConsent' => true, 'location' => $bad]) === null, 'Lokasi invalid diterima');
check(dashboard_location_maps_url('-6.1808218', '106.9913709') === 'https://www.google.com/maps/search/?api=1&query=-6.1808218%2C106.9913709', 'URL peta salah');
check(dashboard_location_maps_url('0', '0') !== null, 'Nol adalah lokasi valid');
foreach ([[null, null], [91, 0], [0, 181], ['<script>', 0], [INF, 0]] as [$a, $b]) check(dashboard_location_maps_url($a, $b) === null, 'URL dibuat untuk lokasi invalid');
echo "Tes validasi lokasi dan URL peta berhasil.\n";
