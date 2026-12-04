<?php

declare(strict_types=1);

// Test the actual PHP view with valid and invalid stored coordinates.
function h(mixed $value): string { return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8'); }
function token_input(): void { echo '<input type="hidden" name="_token" value="test">'; }
function dashboard_wib(mixed $value, string $format): string { return 'tanggal tes'; }
$geocodingUnavailable = false;
$geoPage = 1;
$geoHasNext = false;
$geocodingTests = [
    ['id' => 1, 'latitude' => '-6.2000000', 'longitude' => '106.8000000'],
    ['id' => 2, 'latitude' => '0.0000000', 'longitude' => '0.0000000'],
    ['id' => 3, 'latitude' => '91', 'longitude' => '106'],
    ['id' => 4, 'latitude' => '<script>alert(1)</script>', 'longitude' => '106'],
    ['id' => 5, 'latitude' => null, 'longitude' => '106'],
];
ob_start();
require __DIR__.'/../resources/views/includes/geocoding-test.php';
$html = ob_get_clean();
function check(bool $condition, string $message): void { if (!$condition) throw new RuntimeException($message); }
check(substr_count($html, 'class="button geo-map-link"') === 2, 'Only valid coordinates may produce map links');
check(str_contains($html, 'href="https://www.google.com/maps/search/?api=1&amp;query=-6.2000000%2C106.8000000"'), 'Map link must include the stored coordinates');
check(str_contains($html, 'query=0.0000000%2C0.0000000'), 'Zero coordinates are valid');
check(substr_count($html, 'target="_blank" rel="noopener noreferrer"') === 2, 'Map links must protect opener and referrer');
check(substr_count($html, 'Koordinat tidak tersedia.') === 3, 'Invalid coordinates should be unavailable');
check(!str_contains($html, '<script>alert(1)</script>'), 'Invalid data must not be injected');
check(str_contains($html, 'Lihat alamat'), 'Existing address lookup must remain available');
echo "Tes tautan Google Maps pada riwayat berhasil.\n";
