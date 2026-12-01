<?php

declare(strict_types=1);

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Throwable;

final class SsoClient
{
    /** URL konfigurasi tidak boleh mengandung userinfo, query, atau fragment. */
    private function validUrl(mixed $url): bool
    {
        if (!is_string($url) || $url === '' || filter_var($url, FILTER_VALIDATE_URL) === false) return false;
        $parts = parse_url($url);
        if (!is_array($parts) || empty($parts['host']) || isset($parts['user']) || isset($parts['pass']) || isset($parts['query']) || isset($parts['fragment'])) return false;
        if (($parts['scheme'] ?? '') === 'https') return true;
        return app()->environment(['local', 'testing']) && ($parts['scheme'] ?? '') === 'http';
    }

    private function origin(string $url): string
    {
        $p = parse_url($url);
        $scheme = strtolower($p['scheme']);
        return $scheme.'://'.strtolower($p['host']).':'.($p['port'] ?? ($scheme === 'https' ? 443 : 80));
    }

    /** @return array{base: string, login: string, field: string, app_url: string}|null */
    public function settings(): ?array
    {
        $base = config('sso.base_url');
        $field = config('sso.token_field');
        $appUrl = config('app.url');
        $login = config('sso.login_url') ?: $base;
        if (!$this->validUrl($base) || !$this->validUrl($login) || !$this->validUrl($appUrl)
            || $this->origin($base) !== $this->origin($login)
            || !is_string($field) || !preg_match('/^[a-zA-Z0-9_-]{1,100}$/D', $field)) return null;
        return ['base' => rtrim($base, '/'), 'login' => $login, 'field' => $field, 'app_url' => $appUrl];
    }

    /** Hanya tujuan yang memang dihasilkan validate.php, pada origin dan base path SSO. */
    private function approvedRedirect(mixed $value, string $base): ?array
    {
        if (!is_string($value) || strlen($value) > 4096 || filter_var($value, FILTER_VALIDATE_URL) === false) return null;
        $parts = parse_url($value);
        $baseParts = parse_url($base);
        if (!is_array($parts) || !is_array($baseParts) || isset($parts['user']) || isset($parts['pass']) || isset($parts['fragment'])
            || !isset($parts['scheme'], $parts['host'], $parts['path']) || $this->origin($value) !== $this->origin($base)) return null;
        $prefix = rtrim($baseParts['path'] ?? '', '/');
        $allowed = [$prefix.'/logout.php' => 'invalid', $prefix.'/error/401.php' => 'denied', $prefix.'/error/403.php' => 'denied'];
        $status = $allowed[$parts['path']] ?? null;
        if ($status === null) return null;
        $params = [];
        if (isset($parts['query'])) {
            if ($status !== 'invalid' || strlen($parts['query']) > 2048) return null;
            parse_str($parts['query'], $params);
            foreach ($params as $key => $param) {
                if (!in_array($key, ['url', 'id'], true) || !is_string($param) || strlen($param) > 1024 || preg_match('/[\x00-\x1f\x7f]/', $param)) return null;
            }
        }
        $destination = $base.substr($parts['path'], strlen($prefix));
        if ($params) $destination .= '?'.http_build_query($params, '', '&', PHP_QUERY_RFC3986);
        return ['status' => $status, 'redirect' => $destination];
    }

    /** @return array{status: string, name?: string, redirect?: string} */
    public function validateToken(mixed $token): array
    {
        $settings = $this->settings();
        if (!$settings) return ['status' => 'unavailable'];
        if (!is_string($token) || $token === '' || strlen($token) > 8192 || preg_match('/[\x00-\x20\x7f]/', $token)) return ['status' => 'invalid'];
        try {
            $response = Http::withToken($token)->acceptJson()->timeout(10)->connectTimeout(5)
                ->withoutRedirecting()->get($settings['base'].'/api/validate.php', ['url' => $settings['app_url']]);
        } catch (Throwable $e) {
            // Do not log the exception: it may include credentials or request details.
            return ['status' => 'unavailable'];
        }
        if (in_array($response->status(), [401, 403], true)) return ['status' => 'invalid'];
        if (!$response->successful()) return ['status' => 'unavailable'];
        $data = $response->json();
        if (!is_array($data) || !array_key_exists('success', $data)) return ['status' => 'unavailable'];
        if ($data['success'] === false) return $this->approvedRedirect($data['redirect_url'] ?? null, $settings['base']) ?? ['status' => 'invalid'];
        if ($data['success'] !== true) return ['status' => 'unavailable'];
        $user = $data['data'] ?? null;
        if (!is_array($user) || !isset($user['id_user']) || !is_scalar($user['id_user']) || trim((string) $user['id_user']) === '') return ['status' => 'invalid'];
        if (!is_string($user['nama_role'] ?? null) || strcasecmp(trim($user['nama_role']), 'Super Admin') !== 0) return ['status' => 'forbidden'];
        $name = is_string($user['nama_user'] ?? null) ? trim($user['nama_user']) : '';
        return ['status' => 'ok', 'name' => mb_substr($name ?: 'Super Admin', 0, 120)];
    }
}
