<?php

declare(strict_types=1);
namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;
use Throwable;

final class PublicController extends Controller
{
    public function page(Request $request): Response
    {
        if (!$request->isMethod('GET')) abort(405);
        $page = $request->query('page', 'home');
        if ($page === 'official') return response()->view('official');
        if ($page !== 'home') abort(404);
        return response()->view('home', ['publicLinks'=>links(true)]);
    }

    public function api(Request $request, string $api): Response
    {
        if ($api === 'health') {
            if (!$request->isMethod('GET')) abort(405);
            try { db()->query('SELECT 1'); return response()->json(['ok'=>true]); }
            catch (Throwable) { return response()->json(['ok'=>false], 500); }
        }
        if ($api === 'icon') {
            if (!$request->isMethod('GET')) abort(405);
            $name = $request->query('file');
            $path = is_string($name) ? uploaded_icon_path($name) : null;
            if ($path === null || !is_file($path)) abort(404);
            return response()->file($path, ['Content-Type'=>str_ends_with($name, '.png') ? 'image/png' : 'image/jpeg', 'X-Content-Type-Options'=>'nosniff', 'Cache-Control'=>'public, max-age=86400']);
        }
        if ($api !== 'track') return response()->json(['error'=>'Tidak ditemukan'], 404);
        if (!$request->isMethod('POST')) return response()->json(['error'=>'Metode tidak diizinkan'], 405);
        $body = json_decode($request->getContent(), true);
        if (!is_array($body) || !in_array($body['eventType'] ?? null, ['view', 'link_click', 'social_click', 'link_action', 'location_shared'], true)) return response()->json(['ok'=>false, 'error'=>'Jenis event tidak valid'], 400);
        $coordinates = analytics_location($body);
        if ($body['eventType'] === 'location_shared' && $coordinates === null) return response()->json(['ok'=>false, 'error'=>'Lokasi tidak valid atau persetujuan tidak ada'], 400);
        $userAgent = substr((string) $request->header('User-Agent', ''), 0, 700);
        [$device, $browser, $os] = parse_agent($userAgent);
        $linkKey = clean($body['linkKey'] ?? null, 120);
        $address = $request->server('REMOTE_ADDR');
        $fallback = 'anon-'.substr(hash('sha256', (string) $address.$userAgent.gmdate('Y-m-d')), 0, 24);
        try {
            $params = [$body['eventType'], $linkKey, $linkKey, clean($body['targetLabel'] ?? null, 180), clean($body['visitorId'] ?? null, 120) ?? $fallback, analytics_client_ip($address), clean($body['path'] ?? null, 240) ?? '/', clean($body['referrer'] ?? null, 500), $userAgent, $device, $browser, $os];
            // Aktivitas tanpa lokasi tetap berfungsi walaupun migrasi lokasi belum dijalankan.
            if ($coordinates !== null) {
                $stmt = db()->prepare('INSERT INTO analytics_events (event_type, link_id, link_key, target_label, visitor_id, ip_address, path, referrer, user_agent, device, browser, os, latitude, longitude) VALUES (?, (SELECT id FROM links WHERE `key` = ?), ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)');
                $params[] = $coordinates['latitude'];
                $params[] = $coordinates['longitude'];
            } else {
                $stmt = db()->prepare('INSERT INTO analytics_events (event_type, link_id, link_key, target_label, visitor_id, ip_address, path, referrer, user_agent, device, browser, os) VALUES (?, (SELECT id FROM links WHERE `key` = ?), ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)');
            }
            $stmt->execute($params);
            return response()->json(['ok'=>true, 'tracked'=>true]);
        } catch (Throwable $e) {
            error_log('SAIMED tracking: '.$e->getMessage());
            return response()->json(['ok'=>true, 'tracked'=>false], 202);
        }
    }
}
