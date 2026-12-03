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
    require __DIR__.'/../app/Services/PhotoCoordinates.php';
    require __DIR__.'/../app/Services/PhotoGeocoding.php';
    class StubDatabase {
        public string $sql = '';
        public array $params = [];
        public function query(string $sql): void {}
        public function prepare(string $sql): self { $this->sql = $sql; return $this; }
        public function execute(array $params): void { $this->params = $params; }
        public function close(): void {}
    }
    $database = new StubDatabase();
    function db(): StubDatabase { global $database; return $database; }
    function app(string $class): object { return new $class(); }
    function config(string $key): string { return 'fake-private-key'; }
    function storage_path(string $path): string { return __DIR__.'/../node_modules/geocoding-smoke/'.$path; }

    $service = new \App\Services\PhotoGeocoding();
    $result = $service->save(new \Illuminate\Http\UploadedFile(__DIR__.'/fixtures/geocoding-gps.jpg'));
    if ($result['address'] !== 'Alamat demo' || abs($result['latitude'] + 6.2083333) > 0.0000001) throw new \RuntimeException('Hasil salah');
    if (count($database->params) !== 3 || str_contains($database->sql, 'address') || $database->params[1] != $result['latitude']) throw new \RuntimeException('Penyimpanan salah');
    if (!is_file(storage_path('app/private/geocoding-photos/'.$database->params[0]))) throw new \RuntimeException('Foto tidak tersimpan');
    unlink(storage_path('app/private/geocoding-photos/'.$database->params[0]));
    if (\Illuminate\Support\Facades\Http::$query['key'] !== 'fake-private-key') throw new \RuntimeException('Konfigurasi API salah');
    \Illuminate\Support\Facades\Http::$status = 'REQUEST_DENIED';
    try { $service->reverse(-6.2, 106.8); throw new \RuntimeException('Request ditolak diterima'); }
    catch (\App\Services\GeocodingException $e) { if (str_contains($e->getMessage(), 'fake-private-key')) throw new \RuntimeException('Kunci terekspos'); }
    echo "Tes layanan geocoding dengan stub berhasil.\n";
}
