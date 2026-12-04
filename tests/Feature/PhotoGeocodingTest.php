<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Services\GeocodingException;
use App\Services\PhotoGeocoding;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

final class PhotoGeocodingTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        config(['sso.base_url' => 'http://sso.example.test/test-sso', 'sso.login_url' => '', 'sso.token_field' => 'jwt_token', 'app.url' => 'http://saimed.example.test', 'session.driver' => 'array']);
        Http::preventStrayRequests();
    }

    private function grant(string $role = 'Super Admin'): void
    {
        Http::fake(['sso.example.test/*' => Http::response(['success' => true, 'data' => ['id_user' => 5, 'nama_user' => 'Admin Uji', 'nama_role' => $role]], 200)]);
    }

    public function test_reverse_geocoding_uses_google_and_does_not_leak_key_on_error(): void
    {
        config(['geocoding.api_key' => 'test-key']);
        Http::fake(['maps.googleapis.com/*' => Http::response(['status' => 'OK', 'results' => [['formatted_address' => 'Alamat Uji', 'geometry' => ['location_type' => 'ROOFTOP']]]])]);
        $this->assertSame(['address' => 'Alamat Uji', 'location_type' => 'ROOFTOP'], (new PhotoGeocoding())->reverse(-6.2, 106.8));
        Http::assertSent(fn ($request) => str_starts_with($request->url(), 'https://maps.googleapis.com/maps/api/geocode/json?') && str_contains($request->url(), 'latlng='));
    }

    public function test_google_rejection_does_not_expose_api_key(): void
    {
        config(['geocoding.api_key' => 'secret-value']);
        Http::fake(['maps.googleapis.com/*' => Http::response(['status' => 'REQUEST_DENIED', 'error_message' => 'secret-value'], 200)]);
        try { (new PhotoGeocoding())->reverse(-6.2, 106.8); $this->fail('Request accepted'); }
        catch (GeocodingException $e) { $this->assertStringNotContainsString('secret-value', $e->getMessage()); }
    }

    public function test_upload_requires_super_admin(): void
    {
        $service = $this->mock(PhotoGeocoding::class);
        $service->shouldNotReceive('save');
        $this->post('/?page=admin&tab=geocoding', ['action' => 'geocoding_test'])->assertStatus(401);
        $this->grant('Admin');
        $this->withSession(['sso_token' => 'valid.jwt', 'sso_last' => time()])->post('/?page=admin&tab=geocoding', ['action' => 'geocoding_test'])->assertForbidden();
    }

    public function test_upload_requires_consent(): void
    {
        $this->grant();
        $service = $this->mock(PhotoGeocoding::class);
        $service->shouldNotReceive('save');
        $this->withSession(['sso_token' => 'valid.jwt', 'sso_last' => time()])->post('/?page=admin&tab=geocoding', ['action' => 'geocoding_test'])->assertRedirect('?page=admin&tab=geocoding')->assertSessionHas('notice');
    }

    public function test_photo_deletion_requires_super_admin(): void
    {
        $service = $this->mock(PhotoGeocoding::class);
        $service->shouldNotReceive('delete');
        $this->post('/?page=admin&tab=geocoding', ['action' => 'geocoding_delete', 'id' => '1'])->assertStatus(401);
        $this->grant('Admin');
        $this->withSession(['sso_token' => 'valid.jwt', 'sso_last' => time()])
            ->post('/?page=admin&tab=geocoding', ['action' => 'geocoding_delete', 'id' => '1'])->assertForbidden();
    }

    public function test_super_admin_sees_transient_result_after_save(): void
    {
        $this->grant();
        $service = $this->mock(PhotoGeocoding::class);
        $service->shouldReceive('save')->once()->andReturn(['latitude' => -6.2, 'longitude' => 106.8, 'address' => 'Alamat Uji', 'location_type' => 'ROOFTOP', 'warning' => '']);
        $this->withSession(['sso_token' => 'valid.jwt', 'sso_last' => time()])->post('/?page=admin&tab=geocoding', ['action' => 'geocoding_test', 'consent' => '1', 'latitude' => '-6.2', 'longitude' => '106.8', 'photo' => UploadedFile::fake()->create('foto.jpg', 10, 'image/jpeg')])
            ->assertOk()->assertSee('Alamat Uji')->assertSee('Google Maps')->assertHeader('Cache-Control', 'no-store, private');
    }

    public function test_camera_submission_returns_transient_json(): void
    {
        $this->grant();
        $service = $this->mock(PhotoGeocoding::class);
        $service->shouldReceive('save')->once()->withArgs(fn ($photo, $lat, $lng) => $photo instanceof UploadedFile && $lat === '-6.2' && $lng === '106.8')
            ->andReturn(['latitude' => -6.2, 'longitude' => 106.8, 'address' => '', 'location_type' => '', 'warning' => 'Alamat belum tersedia']);
        $this->withSession(['sso_token' => 'valid.jwt', 'sso_last' => time()])->withHeader('Accept', 'application/json')
            ->post('/?page=admin&tab=geocoding', ['action' => 'geocoding_test', 'consent' => '1', 'latitude' => '-6.2', 'longitude' => '106.8', 'photo' => UploadedFile::fake()->create('foto.jpg', 10, 'image/jpeg')])
            ->assertOk()->assertJsonPath('ok', true)->assertJsonPath('result.warning', 'Alamat belum tersedia')->assertHeader('Cache-Control', 'no-store, private');
    }

    public function test_missing_or_invalid_browser_coordinates_are_rejected(): void
    {
        $this->grant();
        $photo = new UploadedFile(base_path('tests/fixtures/geocoding-no-gps.jpg'), 'foto.jpg', 'image/jpeg', null, true);
        $this->withSession(['sso_token' => 'valid.jwt', 'sso_last' => time()])->withHeader('Accept', 'application/json')
            ->post('/?page=admin&tab=geocoding', ['action' => 'geocoding_test', 'consent' => '1', 'latitude' => '91', 'longitude' => '106.8', 'photo' => $photo])
            ->assertStatus(422)->assertJsonPath('ok', false);
    }

    public function test_address_lookup_requires_super_admin(): void
    {
        $service = $this->mock(PhotoGeocoding::class);
        $service->shouldNotReceive('addressForRecord');
        $this->postJson('/?page=admin&tab=geocoding', ['action' => 'geocoding_address', 'id' => '1'])->assertUnauthorized();
        $this->grant('Admin');
        $this->withSession(['sso_token' => 'valid.jwt', 'sso_last' => time()])
            ->postJson('/?page=admin&tab=geocoding', ['action' => 'geocoding_address', 'id' => '1'])->assertForbidden();
    }

    public function test_super_admin_can_fetch_address_temporarily_for_record(): void
    {
        $this->grant();
        $service = $this->mock(PhotoGeocoding::class);
        $service->shouldReceive('addressForRecord')->once()->with(7)->andReturn(['address' => 'Alamat Uji', 'location_type' => 'ROOFTOP']);
        $this->withSession(['sso_token' => 'valid.jwt', 'sso_last' => time()])
            ->postJson('/?page=admin&tab=geocoding', ['action' => 'geocoding_address', 'id' => '7', 'latitude' => '0', 'longitude' => '0'])
            ->assertOk()->assertJsonPath('address', 'Alamat Uji')->assertHeader('Cache-Control', 'no-store, private')
            ->assertSessionMissing('address');
    }

    public function test_address_lookup_rejects_bad_and_missing_ids(): void
    {
        $this->grant();
        $service = $this->mock(PhotoGeocoding::class);
        $service->shouldReceive('addressForRecord')->once()->with(999)->andReturn(null);
        $this->withSession(['sso_token' => 'valid.jwt', 'sso_last' => time()])
            ->postJson('/?page=admin&tab=geocoding', ['action' => 'geocoding_address', 'id' => 'not-valid'])->assertStatus(422);
        $this->postJson('/?page=admin&tab=geocoding', ['action' => 'geocoding_address', 'id' => '999'])->assertNotFound();
    }

    public function test_address_lookup_is_rate_limited(): void
    {
        $this->grant();
        $service = $this->mock(PhotoGeocoding::class);
        $service->shouldNotReceive('addressForRecord');
        $key = 'geocoding-address:'.hash('sha256', '5');
        for ($i = 0; $i < 30; $i++) \Illuminate\Support\Facades\RateLimiter::hit($key, 60);
        $this->withSession(['sso_token' => 'valid.jwt', 'sso_last' => time()])
            ->postJson('/?page=admin&tab=geocoding', ['action' => 'geocoding_address', 'id' => '1'])
            ->assertStatus(429)->assertHeader('Cache-Control', 'no-store, private');
        \Illuminate\Support\Facades\RateLimiter::clear($key);
    }

    public function test_address_lookup_handles_google_failure_safely(): void
    {
        $this->grant();
        $service = $this->mock(PhotoGeocoding::class);
        $service->shouldReceive('addressForRecord')->once()->with(1)->andThrow(new GeocodingException('Alamat tidak tersedia.'));
        $this->withSession(['sso_token' => 'valid.jwt', 'sso_last' => time()])
            ->postJson('/?page=admin&tab=geocoding', ['action' => 'geocoding_address', 'id' => '1'])
            ->assertStatus(422)->assertJsonPath('message', 'Alamat tidak tersedia.')->assertHeader('Cache-Control', 'no-store, private');
    }

    public function test_authorized_photo_response_is_private(): void
    {
        $this->grant();
        $service = $this->mock(PhotoGeocoding::class);
        $service->shouldReceive('imagePath')->once()->with(1)->andReturn(base_path('tests/fixtures/geocoding-no-gps.jpg'));
        $this->withSession(['sso_token' => 'valid.jwt', 'sso_last' => time()])->get('/?page=admin&tab=geocoding&photo=1')
            ->assertOk()->assertHeader('Cache-Control', 'no-store, private')->assertHeader('X-Content-Type-Options', 'nosniff');
    }

    public function test_photo_view_requires_super_admin(): void
    {
        $service = $this->mock(PhotoGeocoding::class);
        $service->shouldNotReceive('imagePath');
        $this->get('/?page=admin&tab=geocoding&photo=1')->assertRedirect(route('sso.bridge'));
        $this->grant('Admin');
        $this->withSession(['sso_token' => 'valid.jwt', 'sso_last' => time()])->get('/?page=admin&tab=geocoding&photo=1')->assertForbidden();
    }
}
