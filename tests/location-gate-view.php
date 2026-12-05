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
check(str_contains($html, 'id="location-gate"'), 'Location gate is required');
check(str_contains($html, 'id="public-shell" class="public-shell" hidden'), 'Main content must be hidden initially');
check(str_contains($html, 'id="location-gate-retry"'), 'Location retry action is required');
check(str_contains($html, 'Aktifkan JavaScript'), 'No-JavaScript fallback must be visible');
check(str_contains($html, 'Google Maps') && str_contains($html, 'disimpan bersama aktivitas'), 'Location disclosure is required');
check(!str_contains($html, 'Berbagi lokasi (opsional)'), 'Optional location section must be removed');
echo "Tes tampilan gerbang lokasi berhasil.\n";
