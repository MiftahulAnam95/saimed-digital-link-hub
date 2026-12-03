<?php

declare(strict_types=1);

namespace App\Services;

use InvalidArgumentException;

final class PhotoCoordinates
{
    /** @return array{latitude: float, longitude: float} */
    public function fromJpeg(string $path): array
    {
        if (!function_exists('exif_read_data')) throw new InvalidArgumentException('Ekstensi PHP EXIF belum aktif di server.');
        $exif = @exif_read_data($path, 'GPS', true, false);
        $gps = is_array($exif) ? ($exif['GPS'] ?? []) : [];
        if (!is_array($gps)) $gps = [];
        return $this->fromGps($gps);
    }

    /** @return array{latitude: float, longitude: float} */
    public function fromGps(array $gps): array
    {
        $lat = $this->coordinate($gps['GPSLatitude'] ?? null, $gps['GPSLatitudeRef'] ?? null, 'N', 'S', 90);
        $lng = $this->coordinate($gps['GPSLongitude'] ?? null, $gps['GPSLongitudeRef'] ?? null, 'E', 'W', 180);
        if ($lat === null || $lng === null) throw new InvalidArgumentException('Foto tidak memiliki metadata GPS yang valid. Gunakan foto JPEG asli dengan lokasi aktif.');
        return ['latitude' => $lat, 'longitude' => $lng];
    }

    private function coordinate(mixed $parts, mixed $ref, string $positive, string $negative, int $limit): ?float
    {
        if (!is_array($parts) || count($parts) !== 3 || !is_string($ref)) return null;
        $ref = strtoupper(trim($ref, "\0 \t\r\n"));
        if ($ref !== $positive && $ref !== $negative) return null;
        $values = [];
        foreach (array_values($parts) as $part) {
            if (!is_string($part) && !is_int($part) && !is_float($part)) return null;
            if (!preg_match('/^(\d+(?:\.\d+)?)(?:\/(\d+(?:\.\d+)?))?$/D', (string) $part, $matches)) return null;
            $denominator = isset($matches[2]) ? (float) $matches[2] : 1.0;
            if ($denominator <= 0) return null;
            $values[] = (float) $matches[1] / $denominator;
        }
        if ($values[1] >= 60 || $values[2] >= 60 || $values[0] > $limit) return null;
        $result = $values[0] + $values[1] / 60 + $values[2] / 3600;
        if (!is_finite($result) || $result > $limit) return null;
        return round($ref === $negative ? -$result : $result, 7);
    }
}
