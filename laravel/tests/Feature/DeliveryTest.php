<?php

namespace Tests\Feature;

use Database\Seeders\CatalogSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class DeliveryTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        config(['services.edigit.notifications_enabled' => false]);
        Http::preventStrayRequests();
        $this->seed(CatalogSeeder::class);
        $this->travelTo(new \DateTimeImmutable('2026-11-07T12:00:00Z'));
    }

    public function test_all_24_communes_have_the_expected_two_tariffs(): void
    {
        $rates = collect($this->getJson('/api/catalog')->assertOk()->json('deliveryRates'))->keyBy('id');
        $this->assertCount(24, $rates);
        $this->assertSame(5, $rates['gombe']['amount']);
        $this->assertSame(10, $rates['maluku']['amount']);
        foreach ($rates as $rate) {
            $this->assertSame('USD', $rate['currency']);
            $this->assertSame($rate['distanceKm'] <= 10 ? 5 : 10, $rate['amount']);
        }
    }

    public function test_delivery_is_optional_and_server_uses_commune_rate_instead_of_client_amount(): void
    {
        $this->postJson('/api/orders', $this->order())->assertCreated()
            ->assertJsonPath('order.delivery.included', false)->assertJsonPath('order.total', 260);
        foreach (['gombe' => [5, 265], 'maluku' => [10, 270]] as $commune => [$fee, $total]) {
            $this->postJson('/api/orders', $this->order() + ['includeDelivery' => true, 'deliveryRateId' => $commune,
                'deliveryFee' => 0, 'delivery' => ['included' => true, 'fee' => 0]])->assertCreated()
                ->assertJsonPath('order.delivery.fee', $fee)->assertJsonPath('order.total', $total)
                ->assertJsonPath('order.totalBv', 100)->assertJsonPath('order.promotions.gifts.0.quantity', 1);
        }
    }

    public function test_discount_applies_to_products_and_delivery_is_added_once(): void
    {
        DB::table('discounts')->insert(['code' => 'AUTO10', 'type' => 'percent', 'value' => 10, 'active' => true,
            'rules' => json_encode(['automatic' => true]), 'created_at' => now()->toIso8601String(), 'updated_at' => now()->toIso8601String()]);
        $this->postJson('/api/orders', $this->order() + ['includeDelivery' => true, 'deliveryRateId' => 'gombe'])
            ->assertCreated()->assertJsonPath('order.discountAmount', 26)->assertJsonPath('order.delivery.fee', 5)
            ->assertJsonPath('order.total', 239);
    }

    public function test_unknown_disabled_out_of_country_and_invalid_delivery_choices_are_rejected(): void
    {
        DB::table('delivery_rates')->where('id', 'gombe')->update(['active' => false]);
        foreach ([['includeDelivery' => true, 'deliveryRateId' => 'unknown'], ['includeDelivery' => true],
            ['includeDelivery' => true, 'deliveryRateId' => 'gombe'], ['includeDelivery' => 'true'],
            ['includeDelivery' => true, 'deliveryRateId' => 'maluku', 'market' => 'usa'],
            ['includeDelivery' => true, 'deliveryRateId' => 'maluku', 'customer' => ['firstName' => 'Test', 'phone' => '+243812345678', 'address1' => 'Test', 'city' => 'Matadi']]] as $change) {
            $this->postJson('/api/orders', array_replace($this->order(), $change))->assertStatus(400);
        }
    }

    public function test_only_admin_can_change_tariffs_and_old_orders_keep_the_original_delivery_fee(): void
    {
        $this->putJson('/api/admin/delivery-rates/gombe', ['amount' => 10])->assertUnauthorized();
        $created = $this->postJson('/api/orders', $this->order() + ['includeDelivery' => true, 'deliveryRateId' => 'gombe'])
            ->assertCreated()->assertJsonPath('order.total', 265)->json('order');
        $snapshot = DB::table('orders')->where('id', $created['id'])->value('delivery_snapshot');
        DB::table('admin_users')->insert(['email' => 'admin@example.test', 'full_name' => 'Test', 'password_hash' => Hash::make('excellent-secret'),
            'active' => true, 'created_at' => now()->toIso8601String(), 'updated_at' => now()->toIso8601String()]);
        $this->postJson('/api/admin/login', ['email' => 'admin@example.test', 'password' => 'excellent-secret'])->assertOk();
        $this->putJson('/api/admin/delivery-rates/gombe', ['amount' => 10, 'active' => true])->assertOk()->assertJsonPath('deliveryRate.amount', 10);
        $this->putJson('/api/admin/delivery-rates/gombe', ['amount' => -5])->assertStatus(400);
        $this->putJson('/api/admin/delivery-rates/gombe', ['amount' => 0])->assertStatus(400);
        $this->putJson('/api/admin/delivery-rates/gombe', ['amount' => 10, 'active' => ['bad']])->assertStatus(400);
        $this->assertSame($snapshot, DB::table('orders')->where('id', $created['id'])->value('delivery_snapshot'));
        $this->postJson('/api/orders', $this->order() + ['includeDelivery' => true, 'deliveryRateId' => 'gombe'])
            ->assertCreated()->assertJsonPath('order.total', 270);
    }

    public function test_rerunning_migration_preserves_changed_tariffs(): void
    {
        DB::table('delivery_rates')->where('id', 'gombe')->update(['amount' => 10, 'active' => false]);
        $migration = require database_path('migrations/2026_11_07_004236_add_commune_delivery_rates.php');
        $migration->up();
        $this->assertDatabaseHas('delivery_rates', ['id' => 'gombe', 'amount' => 10, 'active' => false]);
        $this->assertDatabaseCount('delivery_rates', 24);
    }

    private function order(): array
    {
        return ['market' => 'rdc', 'promotionCountry' => 'CD', 'legalAccepted' => true,
            'customer' => ['firstName' => 'Test', 'phone' => '+243812345678', 'address1' => 'Adresse de test', 'city' => 'Kinshasa', 'country' => 'RDC'],
            'items' => [['id' => 'angel-moon', 'quantity' => 4]]];
    }
}
