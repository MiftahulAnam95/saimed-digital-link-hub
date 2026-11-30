<?php

declare(strict_types=1);

namespace App\Services;

use Throwable;

/** Batas lokal per alamat dan global; gagal tertutup bila berkas tidak dapat disimpan. */
final class LocalLoginLimiter
{
    private const WINDOW = 900;
    private const IP_LIMIT = 5;
    private const GLOBAL_LIMIT = 50;

    public function __construct(private string $path) {}

    public function attempt(AdminCredentials $credentials, mixed $username, mixed $password, mixed $address): string
    {
        if (!is_string($address) || filter_var($address, FILTER_VALIDATE_IP) === false) return 'unavailable';
        $file = @fopen($this->path, 'c+');
        if ($file === false) return 'unavailable';
        @chmod($this->path, 0600);
        try {
            if (!flock($file, LOCK_EX)) return 'unavailable';
            $raw = stream_get_contents($file);
            if (!is_string($raw)) return 'unavailable';
            $data = $raw === '' ? ['all' => [], 'ips' => []] : json_decode($raw, true);
            if (!is_array($data) || !isset($data['all'], $data['ips']) || !is_array($data['all']) || !is_array($data['ips'])) return 'unavailable';
            $now = time();
            $valid = static fn($times) => is_array($times)
                ? array_values(array_filter($times, static fn($t) => is_int($t) && $t > $now - self::WINDOW && $t <= $now)) : [];
            $data['all'] = $valid($data['all']);
            foreach ($data['ips'] as $key => $times) {
                $data['ips'][$key] = $valid($times);
                if (!$data['ips'][$key]) unset($data['ips'][$key]);
            }
            $key = hash('sha256', $address);
            if (count($data['all']) >= self::GLOBAL_LIMIT || count($data['ips'][$key] ?? []) >= self::IP_LIMIT) return 'blocked';
            $ok = $credentials->verify($username, $password);
            if ($ok) unset($data['ips'][$key]);
            else { $data['ips'][$key][] = $now; $data['all'][] = $now; }
            $json = json_encode($data);
            if (!is_string($json) || !rewind($file) || !ftruncate($file, 0) || fwrite($file, $json) !== strlen($json) || !fflush($file)) return 'unavailable';
            return $ok ? 'success' : 'invalid';
        } catch (Throwable) {
            return 'unavailable';
        } finally {
            flock($file, LOCK_UN);
            fclose($file);
        }
    }
}
