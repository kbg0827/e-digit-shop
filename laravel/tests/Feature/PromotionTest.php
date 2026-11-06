<?php

namespace Tests\Feature;

use App\Services\CatalogService;
use Database\Seeders\CatalogSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class PromotionTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        config(['services.edigit.notifications_enabled' => false]);
        Http::preventStrayRequests();
        $this->seed(CatalogSeeder::class);
        $this->travelTo(new \DateTimeImmutable('2026-11-06T12:00:00Z'));
    }

    public function test_usa_sheet_has_all_nine_prices_and_expected_bv(): void
    {
        $products = collect($this->getJson('/api/catalog')->assertOk()->json('products'))->keyBy('id');
        foreach (['alpha-blossom' => [57, 25], 'alphavmax' => [57, 25], 'minoseed' => [57, 25],
            'angel-moon' => [59, 25], 'alphameta' => [60, 25], 'alphaspin-straw' => [199, 100],
            'ismart-s3-pillow' => [230, 100], 'alphaspin' => [639, 300], 'ismart-s3' => [1480, 600]] as $id => [$price, $bv]) {
            $this->assertEquals($price, $products[$id]['prices']['usa']);
            $this->assertEquals($bv, $products[$id]['bv']);
        }
    }

    public function test_gift_is_automatic_at_100_bv_and_snapshot_survives_expiry(): void
    {
        $order = $this->postJson('/api/orders', $this->order())->assertCreated()
            ->assertJsonPath('order.discountCode', 'FLASH-ALPHAMETA-NOV26')
            ->assertJsonPath('order.promotions.gifts.0.label', '1 carton d’AlphaMeta')
            ->assertJsonPath('order.promotions.gifts.0.quantity', 1)
            ->assertJsonPath('order.discountAmount', 0)
            ->assertJsonPath('order.totalBv', 100)->assertJsonPath('order.total', 260)->json('order');
        $snapshot = DB::table('orders')->where('id', $order['id'])->value('promotion_snapshot');
        $this->travelTo(new \DateTimeImmutable('2026-11-11T00:00:00Z'));
        $this->assertSame($snapshot, DB::table('orders')->where('id', $order['id'])->value('promotion_snapshot'));
        $this->postJson('/api/orders', $this->order() + ['discountCode' => 'FLASH-ALPHAMETA-NOV26'])
            ->assertCreated()->assertJsonPath('order.promotions.gifts', []);
    }

    public function test_wrong_country_market_missing_distributor_and_subthreshold_do_not_award_gift(): void
    {
        foreach ([['promotionCountry' => 'US'], ['market' => 'usa'], ['distributorId' => ''],
            ['items' => [['id' => 'angel-moon', 'quantity' => 3]]]] as $changes) {
            $this->postJson('/api/orders', array_replace($this->order(), $changes))
                ->assertCreated()->assertJsonPath('order.promotions.gifts', []);
        }
    }

    public function test_uganda_and_central_africa_receive_their_own_gifts_once_per_receipt(): void
    {
        foreach (['UG' => '1 boîte d’AlphaVmax', 'CM' => '1 set de Café ZenBru', 'CG' => '1 set de Café ZenBru'] as $country => $gift) {
            $this->postJson('/api/orders', array_replace($this->order(), ['promotionCountry' => $country, 'market' => 'afrique',
                'items' => [['id' => 'angel-moon', 'quantity' => 8]]]))->assertCreated()
                ->assertJsonCount(1, 'order.promotions.gifts')->assertJsonPath('order.promotions.gifts.0.label', $gift)
                ->assertJsonPath('order.promotions.gifts.0.quantity', 1)->assertJsonPath('order.totalBv', 200);
        }
    }

    public function test_deadline_uses_country_midnight_and_rechecks_a_stale_code(): void
    {
        $this->travelTo(new \DateTimeImmutable('2026-11-10T22:59:59Z'));
        $this->postJson('/api/orders', $this->order())->assertCreated()->assertJsonCount(1, 'order.promotions.gifts');
        $this->travelTo(new \DateTimeImmutable('2026-11-10T23:00:00Z'));
        $this->postJson('/api/orders', $this->order() + ['discountCode' => 'FLASH-ALPHAMETA-NOV26'])
            ->assertCreated()->assertJsonPath('order.promotions.gifts', []);
    }

    public function test_admin_rules_round_trip_and_best_automatic_discount_is_calculated_on_server(): void
    {
        $offer = app(CatalogService::class)->upsertDiscount(['code' => 'AUTO10', 'type' => 'percent', 'value' => 10, 'active' => true,
            'rules' => ['automatic' => true, 'countries' => ['CD'], 'minBv' => 100, 'startsOn' => '2026-11-01', 'endsOn' => '2026-11-10']]);
        $this->assertTrue($offer['rules']['automatic']);
        $this->postJson('/api/orders', $this->order())->assertCreated()->assertJsonPath('order.discountCode', 'AUTO10')
            ->assertJsonPath('order.discountAmount', 26)->assertJsonPath('order.total', 234);
        $this->travelTo(new \DateTimeImmutable('2026-11-11T00:00:00Z'));
        $this->postJson('/api/orders', $this->order() + ['discountCode' => 'AUTO10'])
            ->assertCreated()->assertJsonPath('order.discountAmount', 0)->assertJsonPath('order.discountCode', null);
    }

    public function test_migration_updates_existing_usa_prices_and_preserves_other_markets_and_disabled_campaigns(): void
    {
        DB::table('product_prices')->where('product_id', 'angel-moon')->where('market_id', 'usa')->update(['amount' => 56]);
        DB::table('discounts')->where('code', 'FLASH-ALPHAMETA-NOV26')->update(['active' => false]);
        $migration = require database_path('migrations/2026_11_06_135532_add_promotion_rules_and_order_snapshot.php');
        $migration->up();
        $this->assertDatabaseHas('product_prices', ['product_id' => 'angel-moon', 'market_id' => 'usa', 'amount' => 59]);
        $this->assertDatabaseHas('product_prices', ['product_id' => 'angel-moon', 'market_id' => 'rdc', 'amount' => 65]);
        $this->assertDatabaseHas('discounts', ['code' => 'FLASH-ALPHAMETA-NOV26', 'active' => false]);
    }

    private function order(): array
    {
        return ['market' => 'rdc', 'promotionCountry' => 'CD', 'distributorId' => 'TEST-123', 'legalAccepted' => true,
            'customer' => ['firstName' => 'Test', 'phone' => '+243812345678', 'address1' => 'Adresse de test', 'country' => 'RDC'],
            'items' => [['id' => 'angel-moon', 'quantity' => 4]]];
    }
}
