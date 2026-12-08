<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Services\SsoClient;
use App\Services\SsoLoginIntent;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

final class SsoController extends Controller
{
    public function bridge(SsoClient $sso): Response
    {
        $settings = $sso->settings();
        if (!$settings || config('session.driver') === 'cookie') return response('SSO belum dikonfigurasi dengan benar. Hubungi administrator.', 503);
        $origin = parse_url($settings['base'], PHP_URL_SCHEME).'://'.parse_url($settings['base'], PHP_URL_HOST);
        $port = parse_url($settings['base'], PHP_URL_PORT);
        if ($port) $origin .= ':'.$port;
        return response()->view('auth.sso-bridge', ['settings' => $settings])
            ->header('Cache-Control', 'no-store, private')
            ->header('Referrer-Policy', 'no-referrer')
            ->header('X-Frame-Options', 'DENY')
            ->header('Content-Security-Policy', "default-src 'none'; script-src 'self'; style-src 'self'; font-src 'self'; connect-src 'self' ".$origin."; base-uri 'none'; form-action 'self'; frame-ancestors 'none'");
    }

    public function start(Request $request, SsoClient $sso): Response
    {
        if (config('session.driver') === 'cookie') return response()->json(['status' => 'unavailable'], 503)->header('Cache-Control', 'no-store');
        $url = $sso->loginUrl();
        if ($url === null) return response()->json(['status' => 'unavailable'], 503)->header('Cache-Control', 'no-store');
        SsoLoginIntent::begin($request->session());
        return response()->json(['status' => 'ok', 'redirect' => $url])->header('Cache-Control', 'no-store');
    }

    public function accept(Request $request, SsoClient $sso): Response
    {
        if (config('session.driver') === 'cookie') return response()->json(['status' => 'unavailable'], 503);
        $token = $request->input('token');
        $result = $sso->validateToken($token);
        if ($result['status'] !== 'ok') {
            $request->session()->forget(['sso_token', 'sso_last']);
            $code = match ($result['status']) { 'forbidden', 'denied', 'blocked' => 403, 'invalid' => 401, default => 503 };
            $payload = ['status' => $result['status']];
            if (isset($result['redirect'])) $payload['redirect'] = $result['redirect'];
            return response()->json($payload, $code)->header('Cache-Control', 'no-store');
        }
        $request->session()->regenerate(true);
        $request->session()->regenerateToken();
        SsoLoginIntent::clear($request->session());
        $request->session()->put(['sso_token' => $token, 'sso_last' => time()]);
        return response()->json(['status' => 'ok'])->header('Cache-Control', 'no-store');
    }
}
