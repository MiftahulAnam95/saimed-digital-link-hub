<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Services\ProfilePhoto;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

final class SsoAdminTest extends TestCase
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

    public function test_admin_redirects_to_sso_and_configuration_fails_closed(): void
    {
        $this->get('/?page=admin')->assertRedirect(route('sso.bridge'));
        $this->post('/?page=admin', ['action' => 'delete'])->assertStatus(401);
        $this->get('/auth/sso')->assertOk()->assertSee('Memeriksa sesi SSO')->assertDontSee('Buka halaman SSO')
            ->assertSee('assets/fonts/roboto/roboto.css')
            ->assertHeader('X-Frame-Options', 'DENY')
            ->assertHeader('Content-Security-Policy', "default-src 'none'; script-src 'self'; style-src 'self'; font-src 'self'; connect-src 'self' http://sso.example.test; base-uri 'none'; form-action 'self'; frame-ancestors 'none'");
        config(['sso.token_field' => '']);
        $this->get('/auth/sso')->assertStatus(503);
        config(['sso.token_field' => 'jwt_token', 'sso.login_url' => 'https://other.example/login']);
        $this->get('/auth/sso')->assertStatus(503);
        config(['sso.login_url' => '', 'session.driver' => 'cookie']);
        $this->get('/auth/sso')->assertStatus(503);
    }

    public function test_super_admin_login_revalidation_and_logout(): void
    {
        $this->grant();
        $this->postJson('/auth/sso', ['token' => 'example.jwt.token'])->assertOk()->assertJson(['status' => 'ok']);
        Http::assertSent(fn ($request) => $request->hasHeader('Authorization', 'Bearer example.jwt.token')
            && $request->url() === 'http://sso.example.test/test-sso/api/validate.php?url=http%3A%2F%2Fsaimed.example.test');
        $this->get('/?page=admin')->assertOk()->assertSee('dash-sidebar', false)->assertSee('Admin Uji')->assertSee('Super Admin')->assertDontSee('Geocoding API (Demo)');
    }

    public function test_removed_geocoding_endpoints_do_not_expose_or_modify_stored_demo_data(): void
    {
        $this->grant();
        $this->withSession(['sso_token' => 'example.jwt.token', 'sso_last' => time()])
            ->get('/?page=admin&tab=geocoding&photo=1')->assertNotFound();
        foreach (['geocoding_test', 'geocoding_delete', 'geocoding_address'] as $action) {
            $this->post('/?page=admin&tab=links', ['action' => $action, 'id' => '1'])->assertNotFound();
        }
    }

    public function test_activity_log_rejects_non_super_admin(): void
    {
        $this->grant('Admin');
        $this->withSession(['sso_token' => 'example.jwt.token', 'sso_last' => time()])
            ->get('/?page=admin&tab=activity-log')->assertForbidden();
    }

    public function test_export_requires_super_admin(): void
    {
        $this->get('/?page=admin&tab=activity-log&export=csv')->assertRedirect(route('sso.bridge'));
        $this->grant('Admin');
        $this->withSession(['sso_token' => 'example.jwt.token', 'sso_last' => time()])
            ->get('/?page=admin&tab=activity-log&export=xlsx')->assertForbidden();
    }

    public function test_profile_photo_uses_validated_sso_user_only(): void
    {
        $this->grant();
        $photo = $this->mock(ProfilePhoto::class);
        $photo->shouldReceive('forUser')->once()->with('5')->andReturn('https://account.example.test/profile/foto.jpg');
        $this->withSession(['sso_token' => 'example.jwt.token', 'sso_last' => time()])
            ->get('/?page=admin')->assertOk()->assertSee('https://account.example.test/profile/foto.jpg');
    }

    public function test_profile_photo_is_not_looked_up_for_forbidden_user(): void
    {
        $this->grant('Admin');
        $photo = $this->mock(ProfilePhoto::class);
        $photo->shouldNotReceive('forUser');
        $this->withSession(['sso_token' => 'example.jwt.token', 'sso_last' => time()])
            ->get('/?page=admin')->assertForbidden();
    }

    public function test_explicit_logout_clears_local_session_and_redirects_browser_to_sso_logout(): void
    {
        $base = 'http://sso.example.test/test-sso';
        Http::fake(['*' => Http::response(['success' => false, 'redirect_url' => $base.'/logout.php?url=encrypted%2Bvalue%3D'], 200)]);
        $this->withSession(['sso_token' => 'example.jwt.token', 'sso_last' => time()])
            ->post('/?page=admin', ['action' => 'logout'])
            ->assertStatus(303)->assertRedirect($base.'/logout.php?url=encrypted%2Bvalue%3D')
            ->assertSessionMissing('sso_token')->assertSessionMissing('sso_last')->assertHeader('Referrer-Policy', 'no-referrer');
        Http::assertSent(fn ($request) => !$request->hasHeader('Authorization')
            && $request->url() === $base.'/api/validate.php?url=http%3A%2F%2Fsaimed.example.test');
        Http::assertSentCount(1);
        $this->get('/?page=admin')->assertRedirect(route('sso.bridge'));
    }

    public function test_logout_clears_local_session_when_sso_is_unavailable(): void
    {
        Http::fake(['*' => Http::response('unavailable', 500)]);
        $this->withSession(['sso_token' => 'example.jwt.token', 'sso_last' => time()])
            ->post('/?page=admin', ['action' => 'logout'])->assertStatus(503)
            ->assertSee('logout SSO tidak dapat diselesaikan')->assertSessionMissing('sso_token');
        $this->get('/?page=admin')->assertRedirect(route('sso.bridge'));
    }

    public function test_logout_rejects_unsafe_destination_and_anonymous_logout_is_local_only(): void
    {
        Http::fake(['*' => Http::response(['success' => false, 'redirect_url' => 'https://attacker.example/logout.php?url=encoded'], 200)]);
        $this->withSession(['sso_token' => 'example.jwt.token', 'sso_last' => time()])
            ->post('/?page=admin', ['action' => 'logout'])->assertStatus(503)->assertSessionMissing('sso_token');
        $this->post('/?page=admin', ['action' => 'logout'])->assertStatus(401)->assertSee('Logout SSO tidak dapat dipastikan');
        Http::assertSentCount(1);
    }

    public function test_login_return_from_sso_root_redirects_once_to_admin_without_authorizing_it(): void
    {
        $base = 'http://sso.example.test/test-sso';
        Http::fake(['*' => Http::response(['success' => false, 'redirect_url' => $base.'/logout.php?url=encoded'], 200)]);
        $this->postJson('/auth/sso/start')->assertOk()->assertSessionHas('sso_admin_return_started');
        // Public tracking and other pages must not consume the marker.
        $this->postJson('/?api=track', ['eventType' => 'invalid'])->assertStatus(400)->assertSessionHas('sso_admin_return_started');
        $this->get('/?page=official')->assertOk()->assertSessionHas('sso_admin_return_started');
        // The browser comes back to APP_URL; this is navigation only, not a login.
        $this->get('/')->assertRedirect('http://localhost/?page=admin')->assertSessionMissing('sso_admin_return_started');
        $this->get('/?page=admin')->assertRedirect(route('sso.bridge'));
        $this->get('/')->assertOk();
    }

    public function test_return_from_sso_completes_login_and_opens_dashboard(): void
    {
        $base = 'http://sso.example.test/test-sso';
        Http::fake(['*' => Http::sequence()
            ->push(['success' => false, 'redirect_url' => $base.'/logout.php?url=encoded'])
            ->push(['success' => true, 'data' => ['id_user' => 1, 'nama_user' => 'Admin Uji', 'nama_role' => 'Super Admin']])
            ->push(['success' => true, 'data' => ['id_user' => 1, 'nama_user' => 'Admin Uji', 'nama_role' => 'Super Admin']])]);
        $this->postJson('/auth/sso/start')->assertOk();
        $this->get('/')->assertRedirect('http://localhost/?page=admin');
        $this->get('/?page=admin')->assertRedirect(route('sso.bridge'));
        $this->postJson('/auth/sso', ['token' => 'valid.jwt.token'])->assertOk();
        $this->get('/?page=admin')->assertOk()->assertSee('dash-sidebar', false)->assertSee('Admin Uji');
    }

    public function test_login_intent_expires_and_does_not_redirect_normal_public_visits(): void
    {
        $this->get('/')->assertOk();
        $this->withSession(['sso_admin_return_started' => time() - 601])->get('/')->assertOk()->assertSessionMissing('sso_admin_return_started');
        $this->withSession(['sso_admin_return_started' => time() + 10])->get('/')->assertOk()->assertSessionMissing('sso_admin_return_started');
        $this->withSession(['sso_admin_return_started' => 'invalid'])->get('/')->assertOk()->assertSessionMissing('sso_admin_return_started');
    }

    public function test_logout_sets_login_return_intent_only_after_sso_logout_url_available(): void
    {
        $base = 'http://sso.example.test/test-sso';
        Http::fake(['*' => Http::response(['success' => false, 'redirect_url' => $base.'/logout.php?url=encoded'], 200)]);
        $this->withSession(['sso_token' => 'example.jwt.token', 'sso_last' => time()])
            ->post('/?page=admin', ['action' => 'logout'])->assertStatus(303)->assertSessionHas('sso_admin_return_started');
        $this->get('/')->assertRedirect('http://localhost/?page=admin')->assertSessionMissing('sso_admin_return_started');
        $this->get('/?page=admin')->assertRedirect(route('sso.bridge'));
    }

    public function test_successful_sso_accept_clears_unused_return_intent(): void
    {
        $this->grant();
        $this->withSession(['sso_admin_return_started' => time()])
            ->postJson('/auth/sso', ['token' => 'example.jwt.token'])->assertOk()->assertSessionMissing('sso_admin_return_started');
        $this->get('/')->assertOk();
    }

    public function test_forbidden_role_fails_closed(): void
    {
        $this->grant('Admin');
        $this->postJson('/auth/sso', ['token' => 'other.jwt'])->assertForbidden()->assertJson(['status' => 'forbidden']);
        $this->get('/?page=admin')->assertRedirect(route('sso.bridge'));
        $this->withSession(['sso_token' => 'old.jwt', 'sso_last' => time()])->get('/?page=admin')->assertForbidden();
    }

    public function test_invalid_token_and_untrusted_redirect_fail_closed(): void
    {
        Http::fake(['*' => Http::response(['success' => false, 'redirect_url' => 'https://attacker.example'], 200)]);
        $this->postJson('/auth/sso', ['token' => 'bad.jwt'])->assertUnauthorized()->assertJson(['status' => 'invalid']);
        $this->withSession(['sso_token' => 'old.jwt', 'sso_last' => time()])->get('/?page=admin')->assertRedirect(route('sso.bridge'));
    }

    public function test_validation_redirects_are_restricted_to_sso_allowlist(): void
    {
        $base = 'http://sso.example.test/test-sso';
        $responses = Http::sequence()
            ->push(['success' => false, 'redirect_url' => $base.'/logout.php?url=encoded%2Bvalue%3D&id=7'])
            ->push(['success' => false, 'redirect_url' => $base.'/error/403.php'])
            ->push(['success' => false, 'redirect_url' => $base.'/error/401.php'])
            ->push(['success' => false, 'type' => 'blocked', 'redirect_url' => $base.'/logout.php?url=encoded'])
            ->push(['success' => false, 'redirect_url' => 'https://attacker.example/logout.php'])
            ->push(['success' => false, 'redirect_url' => $base.'/other.php'])
            ->push(['success' => false, 'redirect_url' => $base.'/logout.php?next=https%3A%2F%2Fattacker.example'])
            ->push(['success' => false, 'redirect_url' => $base.'/error/403.php?url=encoded'])
            ->push(['success' => false, 'redirect_url' => $base.'/logout.php?url=%0D%0AInjected']);
        Http::fake(['*' => $responses]);
        $this->postJson('/auth/sso', ['token' => 'valid-format'])->assertUnauthorized()->assertJson(['status' => 'invalid'])->assertJsonMissingPath('redirect');
        $this->withSession(['sso_token' => 'valid-format', 'sso_last' => time()])->get('/?page=admin')->assertRedirect(route('sso.bridge'));
        $this->postJson('/auth/sso', ['token' => 'valid-format'])->assertForbidden()->assertJson(['status' => 'denied', 'redirect' => $base.'/error/401.php']);
        $this->postJson('/auth/sso', ['token' => 'valid-format'])->assertForbidden()->assertJson(['status' => 'blocked'])->assertJsonMissingPath('redirect');
        for ($i = 0; $i < 5; $i++) {
            $this->postJson('/auth/sso', ['token' => 'valid-format'])->assertUnauthorized()->assertJsonMissingPath('redirect');
        }
    }

    public function test_replaced_sso_session_is_revalidated_without_logging_out_the_new_session(): void
    {
        $base = 'http://sso.example.test/test-sso';
        Http::fake(['*' => Http::sequence()
            ->push(['success' => false, 'redirect_url' => $base.'/error/403.php'])
            ->push(['success' => true, 'data' => ['id_user' => 5, 'nama_user' => 'Admin Baru', 'nama_role' => 'Super Admin']])
            ->push(['success' => true, 'data' => ['id_user' => 5, 'nama_user' => 'Admin Baru', 'nama_role' => 'Super Admin']])]);
        $this->withSession(['sso_token' => 'revoked.jwt', 'sso_last' => time()])
            ->get('/?page=admin')->assertRedirect(route('sso.bridge'))->assertSessionMissing('sso_token');
        $this->postJson('/auth/sso', ['token' => 'fresh.jwt'])->assertOk()->assertJson(['status' => 'ok']);
        $this->get('/?page=admin')->assertOk()->assertSee('Admin Baru');
        Http::assertSentCount(3);
        Http::assertSent(fn ($request) => $request->hasHeader('Authorization', 'Bearer revoked.jwt'));
        Http::assertSent(fn ($request) => $request->hasHeader('Authorization', 'Bearer fresh.jwt'));
    }

    public function test_stale_logout_response_never_logs_out_current_sso_session(): void
    {
        Http::fake(['*' => Http::response(['success' => false, 'redirect_url' => 'http://sso.example.test/test-sso/logout.php?url=encoded'], 200)]);
        $this->withSession(['sso_token' => 'revoked.jwt', 'sso_last' => time()])
            ->get('/?page=admin')->assertRedirect(route('sso.bridge'))->assertSessionMissing('sso_token');
        $this->postJson('/auth/sso', ['token' => 'revoked.jwt'])->assertUnauthorized()->assertJsonMissingPath('redirect');
        $this->withSession(['sso_token' => 'revoked.jwt', 'sso_last' => time()])
            ->post('/?page=admin', ['action' => 'delete', 'id' => 123])->assertUnauthorized()->assertSessionMissing('sso_token');
    }

    public function test_unavailable_sso_and_expired_session_fail_closed(): void
    {
        Http::fake(['*' => Http::response('down', 500)]);
        $this->postJson('/auth/sso', ['token' => 'bad.jwt'])->assertStatus(503);
        $this->withSession(['sso_token' => 'old.jwt', 'sso_last' => time()])->get('/?page=admin')->assertStatus(503);
        $this->withSession(['sso_token' => 'old.jwt', 'sso_last' => time() - 1801])->get('/?page=admin')->assertRedirect(route('sso.bridge'));
    }

    public function test_login_start_obtains_encrypted_url_without_a_token_or_global_logout(): void
    {
        $base = 'http://sso.example.test/test-sso';
        Http::fake(['*' => Http::response(['success' => false, 'redirect_url' => $base.'/logout.php?url=encrypted%2Bvalue%3D'], 200)]);
        $this->postJson('/auth/sso/start')->assertOk()
            ->assertJson(['status' => 'ok', 'redirect' => $base.'/?url=encrypted%2Bvalue%3D'])
            ->assertHeader('Cache-Control', 'no-store, private');
        Http::assertSent(fn ($request) => !$request->hasHeader('Authorization')
            && $request->url() === $base.'/api/validate.php?url=http%3A%2F%2Fsaimed.example.test');
        Http::assertSentCount(1);
    }

    public function test_login_start_rejects_untrusted_and_malformed_sso_responses(): void
    {
        $base = 'http://sso.example.test/test-sso';
        Http::fake(['*' => Http::sequence()
            ->push(['success' => false, 'redirect_url' => 'https://evil.example/logout.php?url=abc'])
            ->push(['success' => false, 'redirect_url' => $base.'/error/403.php?url=abc'])
            ->push(['success' => false, 'redirect_url' => $base.'/logout.php'])
            ->push(['success' => false, 'redirect_url' => $base.'/logout.php?url=abc&url=def'])
            ->push(['success' => false, 'redirect_url' => $base.'/logout.php?url=abc&next=evil'])
            ->push(['success' => false, 'redirect_url' => $base.'/logout.php?url=%0D%0Ainjected'])
            ->push(['success' => true, 'redirect_url' => $base.'/logout.php?url=abc'])
            ->push('not json', 200)
            ->push('unavailable', 500)]);
        for ($i = 0; $i < 9; $i++) $this->postJson('/auth/sso/start')->assertStatus(503)->assertJsonMissingPath('redirect');
    }

    public function test_admin_and_sso_posts_require_csrf_but_tracking_does_not(): void
    {
        $this->app['env'] = 'local';
        $this->post('/auth/sso/start')->assertStatus(419);
        $this->post('/auth/sso', ['token' => 'example'])->assertStatus(419);
        $this->withSession(['sso_token' => 'example.jwt', 'sso_last' => time()])
            ->post('/?page=admin', ['action' => 'logout'])->assertStatus(419);
        $this->post('/?page=admin', ['action' => 'delete'])->assertStatus(419);
        $this->postJson('/?api=track&page=admin', ['eventType' => 'invalid'])->assertStatus(400);
        $this->postJson('/api/track.php', ['eventType' => 'invalid'])->assertStatus(400);
    }
}
