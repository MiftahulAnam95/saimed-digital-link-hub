<?php

declare(strict_types=1);

define('INSTAGRAM', 'https://example.test/instagram');
define('WHATSAPP', 'https://example.test/whatsapp');
function public_path(string $path): string { return __DIR__.'/../public/'.$path; }
function h(mixed $value): string { return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8'); }
function avatar(bool $small = false): void { echo '<span>avatar</span>'; }
function icon(string $name): string { return ''; }
$publicLinks = [];
ob_start();
require __DIR__.'/../resources/views/home.php';
$html = ob_get_clean();
function check(bool $test, string $message): void { if (!$test) throw new RuntimeException($message); }
check(!str_contains($html, 'id="location-gate"'), 'Dedicated location gate must be removed');
check(str_contains($html, 'id="public-shell" class="public-shell" inert'), 'Main content must be visible but inactive initially');
check(str_contains($html, 'id="location-retry"'), 'Location retry action is required');
check(str_contains($html, 'Aktifkan JavaScript'), 'No-JavaScript fallback must be visible');
check(!str_contains($html, 'class="location-disclosure"') && !str_contains($html, 'Lokasi perangkat saat masuk diperlukan'), 'Footer location disclosure must be removed');
check(!str_contains($html, 'Berbagi lokasi (opsional)'), 'Optional location section must be removed');
echo "Tes halaman utama tanpa halaman izin khusus berhasil.\n";
