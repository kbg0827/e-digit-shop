<?php

namespace Tests\Feature;

use Database\Seeders\CatalogSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class ShopApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_catalog_requires_explicit_seed_and_preserves_public_shape(): void
    {
        $this->getJson('/api/catalog')->assertOk()->assertJsonPath('products', []);
        $this->assertDatabaseCount('products', 0);

        $this->seed(CatalogSeeder::class);
        $this->getJson('/api/catalog')->assertOk()
            ->assertJsonPath('config.defaultMarket', 'rdc')
            ->assertJsonPath('products.0.id', 'angel-moon')
            ->assertJsonStructure(['products' => [['id', 'name', 'quantity', 'prices', 'highlights', 'sourceUrl']]]);
    }

    public function test_customer_can_register_favorite_and_place_order_with_stock_decrement(): void
    {
        $this->seed(CatalogSeeder::class);
        DB::table('products')->where('id', 'angel-moon')->update(['quantity' => 5]);

        $this->postJson('/api/auth/register', [
            'firstName' => 'Amina', 'lastName' => 'Nana', 'email' => 'amina@example.test',
            'phone' => '+243 812345678', 'address1' => '1 Avenue Test',
            'password' => 'excellent-secret', 'legalAccepted' => true,
        ])->assertCreated()->assertJsonPath('customer.email', 'amina@example.test');
        $this->postJson('/api/favorites', ['productId' => 'angel-moon'])->assertOk()
            ->assertJsonPath('favoriteIds.0', 'angel-moon');
        $this->postJson('/api/orders', [
            'items' => [['id' => 'angel-moon', 'quantity' => 2]],
            'market' => 'rdc', 'customer' => ['firstName' => 'Amina', 'phone' => '+243 812345678', 'address1' => '1 Avenue Test'],
            'legalAccepted' => true,
        ])->assertCreated()->assertJsonPath('order.status', 'nouvelle')
            ->assertJsonPath('order.total', 130);

        $this->assertSame(3, (int) DB::table('products')->where('id', 'angel-moon')->value('quantity'));
        $this->getJson('/api/account')->assertOk()->assertJsonPath('orders.0.items.0.productId', 'angel-moon');
    }

    public function test_admin_can_read_orders_and_change_status(): void
    {
        $this->seed(CatalogSeeder::class);
        $timestamp = gmdate('Y-m-d\TH:i:s\Z');
        DB::table('admin_users')->insert([
            'full_name' => 'Gestionnaire', 'email' => 'admin@example.test',
            'password_hash' => Hash::make('excellent-secret'), 'active' => 1,
            'created_at' => $timestamp, 'updated_at' => $timestamp,
        ]);
        $this->postJson('/api/admin/login', ['email' => 'admin@example.test', 'password' => 'excellent-secret'])
            ->assertOk()->assertJsonPath('ok', true);
        $this->getJson('/api/admin/catalog')->assertOk()->assertJsonPath('products.0.id', 'angel-moon');
        $this->getJson('/api/admin/orders')->assertOk()->assertJsonPath('statuses.annulee', 'Annulée');
        $this->postJson('/api/orders', [
            'items' => [['id' => 'angel-moon', 'quantity' => 1]], 'market' => 'rdc',
            'customer' => ['firstName' => 'Client', 'phone' => '+243 812345678', 'address1' => '1 Avenue Test'],
            'legalAccepted' => true,
        ])->assertCreated();
        $this->putJson('/api/admin/orders/1/status', ['status' => 'confirmee'])
            ->assertOk()->assertJsonPath('order.status', 'confirmee');
        $this->getJson('/api/admin/orders')->assertOk()->assertJsonPath('orders.0.status', 'confirmee');
    }
}
