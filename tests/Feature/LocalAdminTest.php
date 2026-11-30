<?php

declare(strict_types=1);
namespace Tests\Feature;

use App\Services\AdminCredentialStore;
use Illuminate\Support\Facades\File;
use Tests\TestCase;

final class LocalAdminTest extends TestCase
{
    private string $temporary;
    private string $credentials;

    protected function setUp(): void
    {
        parent::setUp();
        $this->temporary = sys_get_temp_dir().'/saimed-test-'.bin2hex(random_bytes(8));
        mkdir($this->temporary.'/storage/app/private', 0700, true);
        $this->app->useStoragePath($this->temporary.'/storage');
        $this->credentials = $this->temporary.'/admin-local.php';
        $this->app->instance(AdminCredentialStore::class, new AdminCredentialStore($this->credentials));
    }

    protected function tearDown(): void
    {
        File::deleteDirectory($this->temporary);
        parent::tearDown();
    }

    private function configure(string $username = 'admin'): void
    {
        $content = '<?php return '.var_export(['username'=>$username, 'password_hash'=>password_hash('test-password-only-123', PASSWORD_DEFAULT)], true).';';
        file_put_contents($this->credentials, $content);
    }

    public function test_unconfigured_and_anonymous_access_is_closed(): void
    {
        $this->get('/?page=admin')->assertOk()->assertSee('Login admin belum dikonfigurasi');
        $this->get('/?page=admin&export=csv')->assertOk()->assertSee('Login admin belum dikonfigurasi')->assertDontSee('dash-sidebar');
        $this->post('/?page=admin', ['action'=>'delete','id'=>1])->assertForbidden();
    }

    public function test_login_logout_and_credential_change(): void
    {
        $this->configure();
        $this->post('/?page=admin', ['action'=>'local-login','username'=>'admin','password'=>'bad'])->assertRedirect();
        $this->followRedirects($this->post('/?page=admin', ['action'=>'local-login','username'=>'admin','password'=>'test-password-only-123']))
            ->assertOk()->assertSee('dash-sidebar', false)->assertSee('Admin Lokal');
        $this->get('/?page=admin&tab=links')->assertOk()->assertSee('Kelola Tautan');
        $this->configure('changed');
        $this->get('/?page=admin')->assertOk()->assertSee('Login Admin')->assertDontSee('dash-sidebar');
        $this->post('/?page=admin', ['action'=>'local-login','username'=>'changed','password'=>'test-password-only-123'])->assertRedirect();
        $this->post('/?page=admin', ['action'=>'logout'])->assertRedirect();
        $this->get('/?page=admin&export=csv')->assertOk()->assertSee('Login Admin')->assertDontSee('dash-sidebar');
    }

    public function test_public_tracking_rejects_bad_event_and_admin_post_is_not_an_api(): void
    {
        $this->postJson('/?api=track', ['eventType'=>'invalid'])->assertStatus(400);
        $this->post('/?page=admin', ['action'=>'delete','id'=>1])->assertForbidden();
        $this->get('/?page=official')->assertOk()->assertSee('SEDANG DALAM PENGEMBANGAN');
    }

    public function test_csrf_is_required_for_admin_posts_but_not_public_tracking(): void
    {
        // Laravel bypasses CSRF while the application environment is testing.
        $this->app['env'] = 'local';
        $this->post('/?page=admin', ['action' => 'delete'])->assertStatus(419);
        $this->assertContains(\App\Http\Middleware\PreventForgery::class, $this->app['router']->getMiddlewareGroups()['web']);
        $this->post('/?api=health', [])->assertStatus(419);
        $this->postJson('/?api=track&page=admin', ['eventType' => 'invalid'])->assertStatus(400);
        $this->postJson('/api/track.php', ['eventType' => 'invalid'])->assertStatus(400);
        $this->withSession(['_token' => 'test-csrf-token'])
            ->post('/?page=admin', ['action' => 'delete', '_token' => 'test-csrf-token'])
            ->assertForbidden();
    }
}
