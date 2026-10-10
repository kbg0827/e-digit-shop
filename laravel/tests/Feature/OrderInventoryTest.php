<?php

namespace Tests\Feature;

use Database\Seeders\CatalogSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class OrderInventoryTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(CatalogSeeder::class);
    }

    public function test_cancellation_releases_reserved_stock_once_and_keeps_history(): void
    {
        $this->signInAdmin();
        $this->postJson('/api/admin/products/angel-moon/stock-adjustments', ['quantity' => 8, 'reason' => 'Inventaire initial'])
            ->assertCreated()->assertJsonPath('movement.quantityAfter', 8);
        $order = $this->postJson('/api/orders', $this->orderInput(3))->assertCreated()->json('order');
        $this->assertDatabaseHas('products', ['id' => 'angel-moon', 'quantity' => 5]);
        $this->assertDatabaseHas('inventory_movements', ['order_id' => $order['id'], 'change' => -3, 'reason' => 'order_reserved']);

        $this->putJson('/api/admin/orders/'.$order['id'].'/status', ['status' => 'annulee', 'note' => 'Annulation demandée'])
            ->assertOk()->assertJsonPath('order.history.1.toStatus', 'annulee');
        $this->assertDatabaseHas('products', ['id' => 'angel-moon', 'quantity' => 8]);
        $this->putJson('/api/admin/orders/'.$order['id'].'/status', ['status' => 'annulee'])->assertOk();
        $this->assertSame(8, (int) DB::table('products')->where('id', 'angel-moon')->value('quantity'));
        $this->assertSame(1, DB::table('inventory_movements')->where('order_id', $order['id'])->where('reason', 'order_cancelled')->count());
        $this->getJson('/api/admin/products/angel-moon/stock-movements')->assertOk()
            ->assertJsonPath('movements.0.quantityBefore', 5)->assertJsonPath('movements.0.quantityAfter', 8);
    }

    public function test_progression_is_controlled_and_tracking_reaches_customer_account(): void
    {
        $this->postJson('/api/auth/register', [
            'firstName' => 'Client', 'email' => 'client@example.test', 'password' => 'test-password-2026',
            'phone' => '+243812345678', 'legalAccepted' => true,
        ])->assertCreated();
        $orderId = $this->postJson('/api/orders', $this->orderInput())->assertCreated()->json('order.id');
        $this->signInAdmin();
        $path = '/api/admin/orders/'.$orderId.'/status';
        $this->putJson($path, ['status' => 'livree'])->assertStatus(409);
        $this->putJson($path, ['status' => 'confirmee'])->assertOk();
        $this->putJson($path, ['status' => 'en_preparation'])->assertOk();
        $this->putJson($path, [
            'status' => 'en_livraison', 'carrier' => 'Livraison locale', 'trackingNumber' => 'COLIS-123', 'note' => 'Colis confié au livreur',
        ])->assertOk()->assertJsonPath('order.trackingNumber', 'COLIS-123');
        $this->getJson('/api/account')->assertOk()->assertJsonPath('orders.0.carrier', 'Livraison locale')
            ->assertJsonPath('orders.0.history.3.toStatus', 'en_livraison');
        $this->putJson($path, ['status' => 'annulee'])->assertStatus(409);
        $this->putJson($path, ['status' => 'livree'])->assertOk()->assertJsonPath('order.allowedStatuses', ['livree']);
        $this->putJson($path, ['status' => 'confirmee'])->assertStatus(409);
    }

    public function test_insufficient_combined_stock_rolls_back_whole_order(): void
    {
        DB::table('products')->where('id', 'angel-moon')->update(['quantity' => 3]);
        $input = $this->orderInput(2);
        $input['items'][] = ['id' => 'angel-moon', 'quantity' => 2];
        $this->postJson('/api/orders', $input)->assertStatus(409);
        $this->assertDatabaseCount('orders', 0);
        $this->assertDatabaseCount('order_items', 0);
        $this->assertDatabaseCount('inventory_movements', 0);
        $this->assertDatabaseCount('order_status_history', 0);
        $this->assertDatabaseHas('products', ['id' => 'angel-moon', 'quantity' => 3]);
    }

    public function test_stock_adjustments_require_admin_and_valid_quantity_and_reason(): void
    {
        $path = '/api/admin/products/angel-moon/stock-adjustments';
        $this->postJson($path, ['quantity' => 10, 'reason' => 'Inventaire'])->assertUnauthorized();
        $this->getJson('/api/admin/products/angel-moon/stock-movements')->assertUnauthorized();
        $this->signInAdmin();
        foreach ([-1, 1.5, '5'] as $quantity) {
            $this->postJson($path, ['quantity' => $quantity, 'reason' => 'Inventaire'])->assertStatus(400);
        }
        $this->postJson($path, ['quantity' => 5, 'reason' => ''])->assertStatus(400);
        $this->postJson($path, ['quantity' => 0, 'reason' => 'Rupture constatée'])->assertCreated();
        $this->postJson('/api/orders', $this->orderInput())->assertStatus(409);
    }

    public function test_untracked_stock_is_not_invented_when_order_is_cancelled(): void
    {
        DB::table('products')->where('id', 'angel-moon')->update(['quantity' => null]);
        $id = $this->postJson('/api/orders', $this->orderInput())->assertCreated()->json('order.id');
        $this->signInAdmin();
        $this->putJson('/api/admin/orders/'.$id.'/status', ['status' => 'annulee'])->assertOk();
        $this->assertNull(DB::table('products')->where('id', 'angel-moon')->value('quantity'));
        $this->assertDatabaseCount('inventory_movements', 0);
    }

    public function test_order_history_is_limited_to_its_customer(): void
    {
        $this->postJson('/api/auth/register', [
            'firstName' => 'Premier', 'email' => 'first@example.test', 'password' => 'test-password-2026',
            'phone' => '+243812345678', 'legalAccepted' => true,
        ])->assertCreated();
        $this->postJson('/api/orders', $this->orderInput())->assertCreated();
        $this->postJson('/api/auth/logout')->assertOk();
        $this->postJson('/api/auth/register', [
            'firstName' => 'Deuxième', 'email' => 'second@example.test', 'password' => 'test-password-2026',
            'phone' => '+243812345679', 'legalAccepted' => true,
        ])->assertCreated();
        $this->getJson('/api/account')->assertOk()->assertJsonPath('orders', []);
    }

    private function signInAdmin(): void
    {
        $timestamp = gmdate('Y-m-d\TH:i:s\Z');
        $id = DB::table('admin_users')->insertGetId([
            'full_name' => 'Gestionnaire test', 'email' => 'admin@example.test', 'password_hash' => Hash::make('test-password-2026'),
            'active' => true, 'created_at' => $timestamp, 'updated_at' => $timestamp,
        ]);
        $this->withSession(['admin_user_id' => $id]);
    }

    private function orderInput(int $quantity = 1): array
    {
        return [
            'items' => [['id' => 'angel-moon', 'quantity' => $quantity]], 'market' => 'rdc', 'legalAccepted' => true,
            'customer' => ['firstName' => 'Client test', 'phone' => '+243812345678', 'address1' => 'Adresse de test'],
        ];
    }
}
