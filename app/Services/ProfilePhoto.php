<?php

declare(strict_types=1);

namespace App\Services;

use Throwable;

final class ProfilePhoto
{
    /** Foto hanyalah informasi tampilan; kegagalan tidak mempengaruhi autentikasi. */
    public function forUser(string $userId): ?string
    {
        $config = config('profile_photo');
        $baseUrl = $config['base_url'] ?? '';
        if (!$this->validBaseUrl($baseUrl) || empty($config['database']) || empty($config['username'])) return null;
        if ($userId === '' || strlen($userId) > 128 || preg_match('/[\x00-\x1f\x7f]/', $userId)) return null;

        $connection = null;
        try {
            // Koneksi terpisah agar database aplikasi dan database pengguna tidak tertukar.
            mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
            $connection = mysqli_init();
            mysqli_options($connection, MYSQLI_OPT_CONNECT_TIMEOUT, 3);
            mysqli_real_connect($connection, $config['host'], $config['username'], $config['password'], $config['database'], (int) $config['port']);
            mysqli_set_charset($connection, 'utf8mb4');
            $stmt = mysqli_prepare($connection, 'SELECT nama_file FROM photo_profile WHERE id_user = ? LIMIT 1');
            mysqli_stmt_bind_param($stmt, 's', $userId);
            mysqli_stmt_execute($stmt);
            mysqli_stmt_bind_result($stmt, $filename);
            $found = mysqli_stmt_fetch($stmt);
            mysqli_stmt_close($stmt);
            return $found ? $this->urlForFilename($baseUrl, $filename) : null;
        } catch (Throwable $e) {
            // Jangan log kredensial atau detail koneksi.
            return null;
        } finally {
            if ($connection instanceof \mysqli) {
                try { mysqli_close($connection); } catch (Throwable $e) { /* Koneksi mungkin belum berhasil dibuka. */ }
            }
        }
    }

    public function urlForFilename(mixed $baseUrl, mixed $filename): ?string
    {
        if (!$this->validBaseUrl($baseUrl) || !is_string($filename) || $filename === '' || strlen($filename) > 255
            || $filename === '.' || $filename === '..' || preg_match('/[\x00-\x1f\x7f\/\\\\]/', $filename)) return null;
        return rtrim($baseUrl, '/').'/'.rawurlencode($filename);
    }

    private function validBaseUrl(mixed $url): bool
    {
        if (!is_string($url) || strlen($url) > 2048 || filter_var($url, FILTER_VALIDATE_URL) === false) return false;
        $parts = parse_url($url);
        if (!is_array($parts) || empty($parts['host']) || isset($parts['user']) || isset($parts['pass']) || isset($parts['query']) || isset($parts['fragment'])) return false;
        return ($parts['scheme'] ?? '') === 'https'
            || (app()->environment(['local', 'testing']) && ($parts['scheme'] ?? '') === 'http');
    }
}
