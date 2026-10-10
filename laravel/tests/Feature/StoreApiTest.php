<?php

namespace Tests\Feature;

use App\Services\NotificationService;
use Database\Seeders\CatalogSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class StoreApiTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        config([
            'services.edigit.notifications_enabled' => false,
            'services.edigit.mail_to' => '',
            'services.edigit.whatsapp_number' => '',
            'services.edigit.callmebot_api_key' => '',
        ]);
        Http::preventStrayRequests();
    }

    public function test_public_catalog_is_read_only_and_keeps_historical_ids_and_prices(): void
    {
        $this->getJson('/api/catalog')->assertOk()->assertJsonPath('products', []);
        $this->assertDatabaseCount('products', 0);
        $this->seed(CatalogSeeder::class);
        $this->getJson('/api/catalog')->assertOk()
            ->assertJsonPath('config.defaultMarket', 'rdc')
            ->assertJsonPath('products.0.id', 'angel-moon')
            ->assertJsonPath('products.0.prices.rdc', 65)
            ->assertJsonStructure(['config', 'categories', 'markets', 'products' => [['priceLabel', 'sourceUrl', 'image', 'highlights', 'bv', 'quantity']], 'discounts']);
        $this->assertDatabaseCount('customers', 0);
        $this->assertDatabaseCount('admin_users', 0);
    }

    public function test_customer_session_profile_and_favorites_round_trip(): void
    {
        $this->seed(CatalogSeeder::class);
        $this->getJson('/api/account')->assertUnauthorized();
        $this->postJson('/api/auth/register', $this->registration())->assertCreated()->assertJsonPath('customer.email', 'client@example.test');
        $this->postJson('/api/favorites', ['productId' => 'angel-moon'])->assertOk()->assertJsonPath('favoriteIds.0', 'angel-moon');
        $this->putJson('/api/account', ['firstName' => 'Client', 'city' => 'Kinshasa', 'phone' => '+243812345678'])->assertOk()->assertJsonPath('customer.city', 'Kinshasa');
        $this->getJson('/api/account')->assertOk()->assertJsonPath('favorites.0.id', 'angel-moon');
        $this->deleteJson('/api/favorites/angel-moon')->assertOk()->assertJsonPath('favoriteIds', []);
        $this->postJson('/api/auth/logout')->assertOk();
        $this->getJson('/api/account')->assertUnauthorized();
        $this->postJson('/api/auth/login', ['email' => 'client@example.test', 'password' => '  excellent-secret  '])->assertOk();
        $this->postJson('/api/auth/login', ['email' => 'client@example.test', 'password' => 'excellent-secret'])->assertUnauthorized();
    }

    public function test_auth_rejects_wrong_types_and_accepts_legacy_password_hashes(): void
    {
        $this->postJson('/api/auth/register', array_replace($this->registration(), ['legalAccepted' => 'true']))->assertStatus(400);
        $this->postJson('/api/auth/register', array_replace($this->registration(), ['firstName' => ['invalid']]))->assertStatus(400);
        $this->postJson('/api/auth/login', ['email' => 'client@example.test', 'password' => ['invalid']])->assertStatus(400);
        $this->call('POST', '/api/auth/register', [], [], [], ['CONTENT_TYPE' => 'application/json', 'HTTP_ACCEPT' => 'application/json'], 'null')->assertStatus(400);
        $this->call('POST', '/api/auth/register', [], [], [], ['CONTENT_TYPE' => 'application/json', 'HTTP_ACCEPT' => 'application/json'], '{invalid')->assertStatus(400);
        $this->call('POST', '/api/auth/register', [], [], [], ['CONTENT_TYPE' => 'text/plain', 'HTTP_ACCEPT' => 'application/json'], '{}')->assertStatus(415);
        $salt = 'test salt';
        $timestamp = gmdate('Y-m-d\TH:i:s\Z');
        DB::table('customers')->insert([
            'id' => 83, 'first_name' => 'Héritage', 'email' => 'legacy@example.test',
            'password_hash' => 'pbkdf2_sha256$1000$'.bin2hex($salt).'$'.hash_pbkdf2('sha256', 'excellent-secret', $salt, 1000, 64, false),
            'created_at' => $timestamp, 'updated_at' => $timestamp,
        ]);
        $this->postJson('/api/auth/login', ['email' => 'legacy@example.test', 'password' => 'excellent-secret'])->assertOk()->assertJsonPath('customer.id', 83);
        $this->withSession(['customer_expires_at' => time() - 1])->getJson('/api/account')->assertUnauthorized();
    }

    public function test_admin_auth_catalog_and_discount_contracts_are_preserved(): void
    {
        $this->seed(CatalogSeeder::class);
        $this->getJson('/api/admin/catalog')->assertUnauthorized();
        $this->signInAdmin();
        $this->getJson('/api/admin/session')->assertOk()->assertJsonPath('authenticated', true);
        $product = ['name' => 'Produit test', 'category' => 'nutrition', 'price' => 10, 'quantity' => 8, 'active' => true, 'image' => 'img/products/angel-moon.webp'];
        $this->postJson('/api/admin/products', $product)->assertCreated()->assertJsonPath('product.id', 'produit-test');
        $this->putJson('/api/admin/products/produit-test', $product + ['id' => 'autre-produit'])->assertOk()->assertJsonPath('product.id', 'produit-test');
        $this->assertDatabaseMissing('products', ['id' => 'autre-produit']);
        $this->putJson('/api/admin/products/produit-test', array_replace($product, ['quantity' => null]))->assertStatus(409);
        $this->assertDatabaseHas('inventory_movements', ['product_id' => 'produit-test', 'reason' => 'initial_stock', 'quantity_after' => 8]);
        $this->postJson('/api/admin/discounts', ['code' => 'TEST 10', 'type' => 'percent', 'value' => 10, 'active' => true])->assertCreated()->assertJsonPath('discount.code', 'TEST-10');
        $this->putJson('/api/admin/discounts/TEST-10', ['code' => 'OTHER', 'type' => 'fixed', 'value' => 5, 'active' => false])->assertOk()->assertJsonPath('discount.code', 'TEST-10')->assertJsonPath('discount.active', false);
        $this->postJson('/api/admin/products', $product + ['prices' => ['rdc' => ['invalid']]])->assertStatus(400);
        $this->postJson('/api/admin/discounts', ['code' => 'BAD', 'value' => 10, 'active' => ['invalid']])->assertStatus(400);
        $this->deleteJson('/api/admin/discounts/TEST-10')->assertOk();
        $this->deleteJson('/api/admin/products/produit-test')->assertOk();
        $this->postJson('/api/admin/logout')->assertOk();
        $this->getJson('/api/admin/catalog')->assertUnauthorized();
    }

    public function test_reviews_require_consent_and_moderation_before_publication(): void
    {
        $review = ['name' => 'Client', 'message' => 'Un accompagnement clair et une commande bien suivie.', 'rating' => 5, 'legalAccepted' => true];
        $this->postJson('/api/testimonials', $review)->assertStatus(400);
        $response = $this->postJson('/api/testimonials', $review + ['publicationConsent' => true])->assertCreated()->assertJsonPath('testimonial.approved', false)->assertJsonPath('testimonial.hasPublicationConsent', true);
        $id = $response->json('testimonial.id');
        $this->getJson('/api/testimonials')->assertOk()->assertJsonPath('testimonials', []);
        $this->signInAdmin();
        $this->putJson('/api/admin/testimonials/'.$id, ['approved' => true])->assertOk();
        $this->getJson('/api/testimonials')->assertOk()->assertJsonPath('testimonials.0.id', $id);
        DB::table('testimonial_publication_consents')->where('testimonial_id', $id)->delete();
        $this->putJson('/api/admin/testimonials/'.$id, ['approved' => true])->assertStatus(409);
        $this->getJson('/api/testimonials')->assertOk()->assertJsonPath('testimonials', []);
        $this->deleteJson('/api/admin/testimonials/'.$id)->assertOk();
    }

    public function test_training_and_consultation_requests_preserve_appointments_and_admin_payloads(): void
    {
        $contact = ['fullName' => 'Client Test', 'email' => 'request@example.test', 'phone' => '+243812345678', 'legalAccepted' => true];
        $this->postJson('/api/formation/inscription', $contact + ['trainingType' => 'Formation contenu'])->assertCreated()->assertJsonPath('inscription.trainingType', 'Formation contenu');
        $date = now('Africa/Kinshasa')->addDay()->format('Y-m-d');
        $consultation = $contact + ['subject' => 'Conseil', 'preferredDate' => $date, 'preferredTime' => '14:30', 'preferredFormat' => 'En ligne'];
        $this->postJson('/api/consultation/demande', $consultation)->assertCreated()->assertJsonPath('consultation.preferredDate', $date.' à 14:30');
        $this->postJson('/api/consultation/demande', array_replace($consultation, ['preferredFormat' => ['invalid']]))->assertStatus(400);
        $this->postJson('/api/formation/inscription', array_replace($contact, ['trainingType' => 'Formation', 'phone' => 'abc']))->assertStatus(400);
        $this->signInAdmin();
        $this->getJson('/api/admin/formation-inscriptions')->assertOk()->assertJsonPath('inscriptions.0.fullName', 'Client Test');
        $this->getJson('/api/admin/consultations')->assertOk()->assertJsonPath('consultations.0.preferredFormat', 'En ligne');
        $this->deleteJson('/api/admin/formation-inscriptions/1')->assertOk();
        $this->deleteJson('/api/admin/consultations/1')->assertOk();
    }

    public function test_base_migration_preserves_imported_tables_when_run_again(): void
    {
        DB::table('categories')->insert(['id' => 'heritage', 'label' => 'Héritage']);
        $migration = require database_path('migrations/2026_09_29_000001_create_shop_tables.php');
        $migration->up();
        $this->assertDatabaseHas('categories', ['id' => 'heritage', 'label' => 'Héritage']);
    }

    public function test_outbox_rejects_missing_channels_and_redirects_without_exposing_secrets(): void
    {
        $service = app(NotificationService::class);
        $this->artisan('edigit:notifications-process')->assertExitCode(0);
        config(['services.edigit.notifications_enabled' => true]);
        $service->enqueue('register', ['firstName' => 'Client', 'email' => 'client@example.test']);
        $this->assertSame(1, $service->process()['failed']);
        $this->assertDatabaseHas('notification_outbox', ['status' => 'retry', 'attempts' => 1]);
        DB::table('notification_outbox')->update(['available_at' => time() - 1]);
        config(['services.edigit.whatsapp_number' => '+243812345678', 'services.edigit.callmebot_api_key' => 'private-test-key']);
        Http::fake(['https://api.callmebot.com/*' => Http::response('private-test-key', 302, ['Location' => 'https://example.test/redirect'])]);
        $this->assertSame(1, $service->process()['failed']);
        $row = DB::table('notification_outbox')->first();
        $this->assertSame('retry', $row->status);
        $this->assertStringNotContainsString('private-test-key', $row->last_error);
        Http::assertSentCount(1);
    }

    public function test_temporary_admin_activation_expires_and_cannot_be_reused_after_account_creation(): void
    {
        config([
            'services.edigit.admin_passcode_hash' => hash('sha256', 'temporary-setup-code'),
            'services.edigit.admin_setup_expires_at' => time() - 1,
        ]);
        $admin = ['fullName' => 'Admin Test', 'email' => 'admin@example.test', 'password' => 'strong-admin-secret', 'setupCode' => 'temporary-setup-code'];
        $this->postJson('/api/admin/register', $admin)->assertUnauthorized();
        $this->assertDatabaseCount('admin_users', 0);
        config(['services.edigit.admin_setup_expires_at' => time() + 3600]);
        $this->postJson('/api/admin/register', $admin)->assertCreated();
        $this->postJson('/api/admin/logout')->assertOk();
        $this->postJson('/api/admin/login', ['passcode' => 'temporary-setup-code'])->assertUnauthorized();
        $this->postJson('/api/admin/login', ['email' => 'admin@example.test', 'password' => 'strong-admin-secret'])->assertOk();
    }

    private function registration(): array
    {
        return ['firstName' => 'Client', 'email' => 'CLIENT@example.test', 'phone' => '+243812345678', 'password' => '  excellent-secret  ', 'legalAccepted' => true];
    }

    private function signInAdmin(): void
    {
        $timestamp = gmdate('Y-m-d\TH:i:s\Z');
        DB::table('admin_users')->insert([
            'full_name' => 'Admin Test', 'email' => 'admin@example.test', 'password_hash' => Hash::make('excellent-secret'),
            'active' => true, 'created_at' => $timestamp, 'updated_at' => $timestamp,
        ]);
        $this->postJson('/api/admin/login', ['email' => 'admin@example.test', 'password' => 'excellent-secret'])->assertOk();
    }
}
