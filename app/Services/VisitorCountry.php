<?php

declare(strict_types=1);

namespace App\Services;

use MaxMind\Db\Reader;
use Throwable;

/** Pencarian lokal saja; data atau IP tidak dikirim ke layanan eksternal. */
final class VisitorCountry
{
    private ?Reader $reader = null;
    private bool $attemptedOpen = false;
    /** @var array<string, ?string> */
    private array $cache = [];

    public function forIp(mixed $ip): ?string
    {
        if (!is_string($ip) || filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE) === false) return null;
        $packed = inet_pton($ip);
        if ($packed === false) return null;
        // Shared carrier-grade NAT and documentation ranges are not visitor locations.
        if (strlen($packed) === 4 && ord($packed[0]) === 100 && (ord($packed[1]) & 0xc0) === 0x40) return null;
        if (strlen($packed) === 16 && substr($packed, 0, 4) === "\x20\x01\x0d\xb8") return null;
        if (array_key_exists($ip, $this->cache)) return $this->cache[$ip];
        if (!$this->attemptedOpen) {
            $this->attemptedOpen = true;
            $path = config('geoip.database_path');
            if (is_string($path) && $path !== '' && is_file($path) && is_readable($path)) {
                try { $this->reader = new Reader($path); } catch (Throwable $e) { /* File hilang atau tidak valid. */ }
            }
        }
        if (!$this->reader) return $this->cache[$ip] = null;
        try {
            $record = $this->reader->get($ip);
            $country = is_array($record) ? ($record['country'] ?? null) : null;
            if (!is_array($country)) return $this->cache[$ip] = null;
            $name = $country['names']['id'] ?? $country['names']['en'] ?? $country['iso_code'] ?? null;
            return $this->cache[$ip] = is_string($name) && trim($name) !== '' ? mb_substr(trim($name), 0, 120) : null;
        } catch (Throwable $e) {
            return $this->cache[$ip] = null;
        }
    }

    public function __destruct()
    {
        if ($this->reader) {
            try { $this->reader->close(); } catch (Throwable $e) { /* Jangan ganggu dashboard. */ }
        }
    }
}
