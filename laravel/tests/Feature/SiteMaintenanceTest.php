<?php

namespace Tests\Feature;

use App\Services\SiteMaintenance;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class SiteMaintenanceTest extends TestCase
{
    use RefreshDatabase;

    private string $stateFile;

    protected function setUp(): void
    {
        parent::setUp();
        $this->stateFile = storage_path('framework/testing-maintenance-'.bin2hex(random_bytes(8)).'.json');
        config(['app.site_maintenance_file' => $this->stateFile]);
    }

    protected function tearDown(): void
    {
        if (is_file($this->stateFile)) {
            unlink($this->stateFile);
        }
        parent::tearDown();
    }

    public function test_only_authenticated_administrators_can_read_or_change_maintenance(): void
    {
        $this->getJson('/api/admin/maintenance')->assertUnauthorized();
        $this->putJson('/api/admin/maintenance', ['enabled' => true, 'expectedEnabled' => false])->assertUnauthorized();
        $this->withSession(['customer_id' => 1])->getJson('/api/admin/maintenance')->assertUnauthorized();
        $this->assertFileDoesNotExist($this->stateFile);
        $this->signInAdmin();
        $this->getJson('/api/admin/maintenance')->assertOk()->assertJsonPath('enabled', false)->assertHeader('Cache-Control', 'no-store, private');
        $this->withSession(['admin_expires_at' => time() - 10])->putJson('/api/admin/maintenance', ['enabled' => true, 'expectedEnabled' => false])->assertUnauthorized();
    }

    public function test_maintenance_blocks_the_store_and_submissions_without_locking_out_admin(): void
    {
        $this->signInAdmin();
        $this->putJson('/api/admin/maintenance', ['enabled' => true, 'expectedEnabled' => false])->assertOk()->assertJsonPath('enabled', true);
        $this->assertTrue((new SiteMaintenance)->enabled());
        foreach (['/', '/boutique', '/produit/alpha-meta', '/checkout.php', '/account.php', '/sitemap.xml', '/?maintenance=false', '/boutique?admin=true'] as $url) {
            $this->get($url)->assertStatus(503)->assertSee('Une courte pause')->assertHeader('Retry-After', '300')->assertHeader('Cache-Control', 'no-store, private');
        }
        $this->getJson('/api/catalog')->assertStatus(503)->assertJsonPath('maintenance', true);
        foreach (['/api/orders', '/api/formation/inscription', '/api/consultation/demande', '/api/testimonials', '/api/auth/register'] as $url) {
            $this->postJson($url, [])->assertStatus(503)->assertJsonPath('maintenance', true);
        }
        $this->assertDatabaseCount('orders', 0);
        $this->assertDatabaseCount('customers', 0);
        $this->get('/admin.php')->assertOk()->assertSee('admin-maintenance-toggle', false);
        $this->getJson('/api/admin/session')->assertOk();
        $this->getJson('/api/admin/catalog')->assertOk();
        $this->postJson('/api/admin/logout')->assertOk();
        $this->postJson('/api/admin/login', ['email' => 'maintenance@example.test', 'password' => 'maintenance-test-secret'])->assertOk();
        $this->getJson('/api/admin/maintenance')->assertOk()->assertJsonPath('enabled', true);
        $this->putJson('/api/admin/maintenance', ['enabled' => false, 'expectedEnabled' => true])->assertOk()->assertJsonPath('enabled', false);
        $this->getJson('/api/catalog')->assertOk();
        $this->get('/')->assertOk();
        $this->assertFalse((new SiteMaintenance)->enabled());
    }

    public function test_invalid_values_and_stale_updates_cannot_silently_change_the_mode(): void
    {
        $this->signInAdmin();
        foreach ([[], ['enabled' => 'true', 'expectedEnabled' => false], ['enabled' => true, 'expectedEnabled' => 0], ['enabled' => null, 'expectedEnabled' => false]] as $payload) {
            $this->putJson('/api/admin/maintenance', $payload)->assertStatus(400);
        }
        $this->assertFalse(app(SiteMaintenance::class)->enabled());
        $this->putJson('/api/admin/maintenance', ['enabled' => true, 'expectedEnabled' => false])->assertOk();
        $this->putJson('/api/admin/maintenance', ['enabled' => false, 'expectedEnabled' => false])->assertStatus(409);
        $this->assertTrue(app(SiteMaintenance::class)->enabled());
    }

    public function test_mode_changes_require_csrf_protection_outside_tests(): void
    {
        $this->signInAdmin();
        $this->app->instance('env', 'local');
        $this->putJson('/api/admin/maintenance', ['enabled' => true, 'expectedEnabled' => false])->assertStatus(419);
        $this->assertFalse(app(SiteMaintenance::class)->enabled());
    }

    public function test_storage_failure_is_reported_without_claiming_success(): void
    {
        $this->signInAdmin();
        config(['app.site_maintenance_file' => $this->stateFile.'/unavailable.json']);
        $this->putJson('/api/admin/maintenance', ['enabled' => true, 'expectedEnabled' => false])->assertStatus(503);
        $this->assertFileDoesNotExist($this->stateFile);
    }

    public function test_corrupted_state_keeps_visitors_out_and_can_be_repaired_from_admin(): void
    {
        $this->signInAdmin();
        foreach (['', '{broken', '{"enabled":"false"}'] as $content) {
            file_put_contents($this->stateFile, $content);
            $this->get('/')->assertStatus(503);
            $this->getJson('/api/admin/maintenance')->assertOk()->assertJsonPath('enabled', true);
            $this->putJson('/api/admin/maintenance', ['enabled' => false, 'expectedEnabled' => true])->assertOk();
            $this->getJson('/api/catalog')->assertOk();
        }
    }

    private function signInAdmin(): void
    {
        DB::table('admin_users')->insert([
            'full_name' => 'Admin Test', 'email' => 'maintenance@example.test',
            'password_hash' => Hash::make('maintenance-test-secret'), 'active' => true,
            'created_at' => now()->toIso8601String(), 'updated_at' => now()->toIso8601String(),
        ]);
        $this->postJson('/api/admin/login', ['email' => 'maintenance@example.test', 'password' => 'maintenance-test-secret'])->assertOk();
    }
}
