<?php

declare(strict_types=1);

// Smoke test tanpa Laravel/MySQL: seluruh HTTP, filesystem upload, dan MySQL di-stub.
namespace Illuminate\Http {
    class UploadedFile {
        public function __construct(private string $path) {}
        public function isValid(): bool { return true; }
        public function getSize(): int { return filesize($this->path); }
        public function getRealPath(): string { return $this->path; }
        public function move(string $directory, string $filename): void { if (!copy($this->path, $directory.'/'.$filename)) throw new \RuntimeException('copy'); }
    }
}
namespace Illuminate\Support\Facades {
    class Http {
        public static array $query = [];
        public static string $status = 'OK';
        public static function acceptJson(): self { return new self(); }
        public function timeout(int $value): self { return $this; }
        public function connectTimeout(int $value): self { return $this; }
        public function withoutRedirecting(): self { return $this; }
        public function get(string $url, array $query): self { self::$query = $query; return $this; }
        public function successful(): bool { return true; }
        public function json(): array { return ['status' => self::$status, 'results' => [['formatted_address' => 'Alamat demo', 'geometry' => ['location_type' => 'ROOFTOP']]]]; }
    }
}
namespace {
    require __DIR__.'/../app/Services/GeocodingException.php';
    require __DIR__.'/../app/Services/PhotoGeocoding.php';
    class StubDatabase {
        public string $sql = '';
        public array $params = [];
        public ?array $row = null;
        public function query(string $sql): void {}
        public function prepare(string $sql): self { $this->sql = $sql; return $this; }
        public function execute(array $params): void { $this->params = $params; }
        public function get_result(): self { return $this; }
        public function fetch_assoc(): ?array { return $this->row; }
        public function close(): void {}
    }
    $database = new StubDatabase();
    function db(): StubDatabase { global $database; return $database; }
    function app(string $class): object { return new $class(); }
    function config(string $key): string { return 'fake-private-key'; }
    function storage_path(string $path): string { return __DIR__.'/../node_modules/geocoding-smoke/'.$path; }

    $service = new \App\Services\PhotoGeocoding();
    $result = $service->save(new \Illuminate\Http\UploadedFile(__DIR__.'/fixtures/geocoding-no-gps.jpg'), '-6.2', '106.8');
    if ($result['address'] !== 'Alamat demo' || abs($result['latitude'] + 6.2) > 0.0000001) throw new \RuntimeException('Hasil salah');
    if (count($database->params) !== 3 || str_contains($database->sql, 'address') || $database->params[1] != $result['latitude']) throw new \RuntimeException('Penyimpanan salah');
    if (!is_file(storage_path('app/private/geocoding-photos/'.$database->params[0]))) throw new \RuntimeException('Foto tidak tersimpan');
    unlink(storage_path('app/private/geocoding-photos/'.$database->params[0]));
    if (\Illuminate\Support\Facades\Http::$query['key'] !== 'fake-private-key') throw new \RuntimeException('Konfigurasi API salah');
    foreach ([['', '106.8'], ['91', '106.8'], ['-6.2', '181'], ['NaN', '106.8'], [null, '106.8'], ['-6e2', '106.8']] as [$lat, $lng]) {
        try { $service->save(new \Illuminate\Http\UploadedFile(__DIR__.'/fixtures/geocoding-no-gps.jpg'), $lat, $lng); throw new \RuntimeException('Invalid location accepted'); }
        catch (\InvalidArgumentException $e) { /* expected */ }
    }
    $database->row = ['latitude' => '-6.2000000', 'longitude' => '106.8000000'];
    $address = $service->addressForRecord(7);
    if ($database->params !== [7] || !str_starts_with($database->sql, 'SELECT latitude, longitude') || $address['address'] !== 'Alamat demo' || \Illuminate\Support\Facades\Http::$query['latlng'] !== '-6.2000000,106.8000000') throw new \RuntimeException('Lookup alamat tidak sesuai data tersimpan');
    $database->row = null;
    \Illuminate\Support\Facades\Http::$query = [];
    if ($service->addressForRecord(999) !== null || \Illuminate\Support\Facades\Http::$query !== []) throw new \RuntimeException('Record tidak ada tidak boleh memanggil Google');
    \Illuminate\Support\Facades\Http::$status = 'REQUEST_DENIED';
    $result = $service->save(new \Illuminate\Http\UploadedFile(__DIR__.'/fixtures/geocoding-no-gps.jpg'), '-6.2', '106.8');
    if ($result['address'] !== '' || $result['warning'] === '') throw new \RuntimeException('Google failure must not prevent saving');
    if (!is_file(storage_path('app/private/geocoding-photos/'.$database->params[0]))) throw new \RuntimeException('Photo was not stored on API failure');
    unlink(storage_path('app/private/geocoding-photos/'.$database->params[0]));
    try { $service->reverse(-6.2, 106.8); throw new \RuntimeException('Request ditolak diterima'); }
    catch (\App\Services\GeocodingException $e) { if (str_contains($e->getMessage(), 'fake-private-key')) throw new \RuntimeException('Kunci terekspos'); }
    echo "Tes layanan geocoding dengan stub berhasil.\n";
}
