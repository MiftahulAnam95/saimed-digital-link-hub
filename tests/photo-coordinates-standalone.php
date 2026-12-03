<?php

declare(strict_types=1);

require __DIR__.'/../app/Services/PhotoCoordinates.php';

use App\Services\PhotoCoordinates;

if (!function_exists('exif_read_data')) { fwrite(STDERR, "Ekstensi EXIF tidak tersedia.\n"); exit(1); }
$reader = new PhotoCoordinates();
$result = $reader->fromJpeg(__DIR__.'/fixtures/geocoding-gps.jpg');
if (abs($result['latitude'] - (-6.2083333)) > 0.0000001 || abs($result['longitude'] - 106.8) > 0.0000001) throw new RuntimeException('Koordinat salah.');
foreach ([[], ['GPSLatitude' => ['1/0', '0/1', '0/1'], 'GPSLatitudeRef' => 'N', 'GPSLongitude' => ['0/1', '0/1', '0/1'], 'GPSLongitudeRef' => 'E']] as $gps) {
    try { $reader->fromGps($gps); throw new RuntimeException('GPS invalid diterima.'); } catch (InvalidArgumentException $e) { /* expected */ }
}
try { $reader->fromJpeg(__DIR__.'/fixtures/geocoding-no-gps.jpg'); throw new RuntimeException('Foto tanpa GPS diterima.'); } catch (InvalidArgumentException $e) { /* expected */ }
echo "Tes EXIF GPS berhasil.\n";
