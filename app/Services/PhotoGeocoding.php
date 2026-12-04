<?php

declare(strict_types=1);

namespace App\Services;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use InvalidArgumentException;
use Throwable;

class PhotoGeocoding
{
    /** @return array{address: string, location_type: string} */
    public function reverse(float $latitude, float $longitude): array
    {
        $key = config('geocoding.api_key');
        if (!is_string($key) || trim($key) === '') throw new GeocodingException('Kunci Geocoding API belum dikonfigurasi di server.');
        try {
            $response = Http::acceptJson()->timeout(10)->connectTimeout(5)->withoutRedirecting()->get('https://maps.googleapis.com/maps/api/geocode/json', [
                'latlng' => sprintf('%.7F,%.7F', $latitude, $longitude),
                'language' => 'id', 'key' => $key,
            ]);
        } catch (Throwable $e) {
            // Jangan menyimpan exception: URL permintaan dapat memuat kunci API dan koordinat.
            throw new GeocodingException('Tidak dapat menghubungi layanan Geocoding.');
        }
        if (!$response->successful()) throw new GeocodingException('Layanan Geocoding tidak tersedia.');
        $data = $response->json();
        if (!is_array($data)) throw new GeocodingException('Respons Geocoding tidak valid.');
        if (($data['status'] ?? '') === 'ZERO_RESULTS') throw new GeocodingException('Alamat tidak ditemukan untuk koordinat foto.');
        if (($data['status'] ?? '') !== 'OK') throw new GeocodingException('Geocoding menolak permintaan. Periksa API, pembatasan kunci, kuota, dan billing.');
        $result = $data['results'][0] ?? null;
        if (!is_array($result) || !is_string($result['formatted_address'] ?? null) || trim($result['formatted_address']) === '') throw new GeocodingException('Alamat tidak tersedia dalam respons Geocoding.');
        $type = $result['geometry']['location_type'] ?? '';
        return ['address' => trim($result['formatted_address']), 'location_type' => is_string($type) ? mb_substr($type, 0, 40) : ''];
    }

    /** Lokasi berasal dari browser; data klien tidak membuktikan keaslian lokasi atau kamera. */
    public function save(UploadedFile $photo, mixed $latitude, mixed $longitude): array
    {
        if (!$photo->isValid() || !is_int($photo->getSize()) || $photo->getSize() < 1 || $photo->getSize() > 8 * 1024 * 1024) throw new InvalidArgumentException('Pilih foto JPEG yang valid, maksimal 8 MB.');
        $path = $photo->getRealPath();
        $info = $path ? @getimagesize($path) : false;
        if (!$info || $info[2] !== IMAGETYPE_JPEG || $info[0] < 1 || $info[1] < 1 || $info[0] > 12000 || $info[1] > 12000 || $info[0] * $info[1] > 40000000) throw new InvalidArgumentException('Gunakan foto JPEG yang valid dengan dimensi maksimal 12000 piksel dan 40 megapiksel.');
        $coordinates = [
            'latitude' => $this->parseCoordinate($latitude, 90),
            'longitude' => $this->parseCoordinate($longitude, 180),
        ];
        try { db()->query('SELECT 1 FROM geocoding_photo_tests LIMIT 1'); }
        catch (Throwable $e) { throw new GeocodingException('Tabel tes lokasi belum tersedia. Periksa konfigurasi database dan migrasi.'); }
        $directory = storage_path('app/private/geocoding-photos');
        if (!is_dir($directory) && !@mkdir($directory, 0700, true) && !is_dir($directory)) throw new GeocodingException('Folder penyimpanan foto tidak tersedia.');
        $filename = bin2hex(random_bytes(24)).'.jpg';
        $destination = $directory.DIRECTORY_SEPARATOR.$filename;
        try {
            $photo->move($directory, $filename);
            @chmod($destination, 0600);
            $stmt = db()->prepare('INSERT INTO geocoding_photo_tests (photo_file, latitude, longitude) VALUES (?, ?, ?)');
            $stmt->execute([$filename, $coordinates['latitude'], $coordinates['longitude']]);
            $stmt->close();
        } catch (Throwable $e) {
            if (is_file($destination)) @unlink($destination);
            throw new GeocodingException('Gagal menyimpan foto atau data. Periksa storage dan tabel geocoding_photo_tests.');
        }
        // Simpan bukti terlebih dahulu; kegagalan Google tidak boleh membatalkan penyimpanan.
        try {
            $result = $this->reverse($coordinates['latitude'], $coordinates['longitude']);
            return $coordinates + $result + ['warning' => ''];
        } catch (Throwable $e) {
            return $coordinates + ['address' => '', 'location_type' => '', 'warning' => 'Foto dan lokasi sudah disimpan, tetapi alamat Google belum tersedia. Periksa konfigurasi, koneksi, kuota dan billing.'];
        }
    }

    private function parseCoordinate(mixed $value, int $limit): float
    {
        if (!is_string($value) || !preg_match('/^-?(?:0|[1-9][0-9]*)(?:\.[0-9]{1,12})?$/D', $value)) {
            throw new InvalidArgumentException('Lokasi browser tidak valid. Ambil lokasi kembali.');
        }
        $number = (float) $value;
        if (!is_finite($number) || abs($number) > $limit) throw new InvalidArgumentException('Lokasi browser di luar rentang yang valid.');
        return round($number, 7);
    }

    public function recent(int $offset = 0): array
    {
        $stmt = db()->prepare('SELECT id, latitude, longitude, created_at FROM geocoding_photo_tests ORDER BY id DESC LIMIT 51 OFFSET ?');
        $stmt->bind_param('i', $offset);
        $stmt->execute();
        $rows = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
        $stmt->close();
        return $rows;
    }

    /** Reverse geocoding hanya untuk koordinat yang sudah ada di database. */
    public function addressForRecord(int $id): ?array
    {
        $stmt = db()->prepare('SELECT latitude, longitude FROM geocoding_photo_tests WHERE id = ? LIMIT 1');
        $stmt->execute([$id]);
        $row = $stmt->get_result()->fetch_assoc();
        $stmt->close();
        if (!$row) return null;
        return $this->reverse((float) $row['latitude'], (float) $row['longitude']);
    }

    public function delete(int $id): void
    {
        $path = $this->imagePath($id);
        if ($path !== null && !@unlink($path)) throw new GeocodingException('Foto tidak dapat dihapus; data tidak dihapus.');
        $stmt = db()->prepare('DELETE FROM geocoding_photo_tests WHERE id = ?');
        $stmt->execute([$id]);
        $stmt->close();
    }

    public function imagePath(int $id): ?string
    {
        $stmt = db()->prepare('SELECT photo_file FROM geocoding_photo_tests WHERE id = ? LIMIT 1');
        $stmt->execute([$id]);
        $row = $stmt->get_result()->fetch_assoc();
        $stmt->close();
        $name = $row['photo_file'] ?? null;
        if (!is_string($name) || !preg_match('/^[a-f0-9]{48}\.jpg$/D', $name)) return null;
        $path = storage_path('app/private/geocoding-photos/'.$name);
        return is_file($path) ? $path : null;
    }
}
