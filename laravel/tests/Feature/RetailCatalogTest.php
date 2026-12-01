<?php

namespace Tests\Feature;

use Database\Seeders\CatalogSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class RetailCatalogTest extends TestCase
{
    use RefreshDatabase;

    private const RETAIL_PRICES = [
        'angel-moon-jour' => 10,
        'angel-moon-nuit' => 10,
        'angel-moon-protege-sexe' => 10,
        'ezeno-au-detail' => 10,
        'cafe-zenbru-au-detail' => 45,
        'savon-minoseed-au-detail' => 15,
    ];

    public function test_seeded_retail_catalogue_displays_the_correct_prices_and_formats(): void
    {
        $this->seed(CatalogSeeder::class);

        $this->get('/boutique')->assertOk()->assertSee('/categorie/ventes-details', false);
        $this->get('/categorie/ventes-details')->assertOk()
            ->assertSee('Ventes détails BZZWORLD')->assertSee('Angel Moon Protège-sexe')
            ->assertDontSee('65 USD par set');
        $this->get('/produit/cafe-zenbru')->assertOk()->assertSee('65 USD par set')->assertDontSee('45 USD');
        $this->get('/produit/les-fondamentaux-du-createur-de-contenu')->assertOk()->assertDontSee('par set');
        $this->get('/sitemap.xml')->assertOk()->assertSee('/categorie/ventes-details', false);

        $catalog = $this->getJson('/api/catalog')->assertOk()->json();
        $retail = collect($catalog['products'])->where('category', 'ventes-details')->keyBy('id');
        $this->assertCount(6, $retail);
        foreach (self::RETAIL_PRICES as $id => $price) {
            $this->assertSame(['rdc' => $price], $retail[$id]['prices']);
            $this->get('/produit/'.$id)->assertOk()->assertSee($price.' USD au détail');
        }
    }

    public function test_upgrade_applies_retail_catalogue_without_resetting_existing_data(): void
    {
        $this->seed(CatalogSeeder::class);
        DB::table('products')->where('category', 'ventes-details')->delete();
        DB::table('categories')->where('id', 'ventes-details')->delete();
        DB::table('products')->where('id', 'zenbru')->update(['price' => 45, 'quantity' => 8]);
        DB::table('product_prices')->where('product_id', 'zenbru')->where('market_id', 'rdc')->update(['amount' => 45]);
        DB::table('product_prices')->insert(['product_id' => 'zenbru', 'market_id' => 'usa', 'amount' => 63]);
        DB::table('product_highlights')->insert(['product_id' => 'zenbru', 'position' => 9, 'text' => 'Prix RDC: 45 USD']);

        $migration = require database_path('migrations/2026_12_01_053604_update_catalog_for_retail_sales.php');
        $migration->up();

        $this->assertDatabaseHas('products', ['id' => 'zenbru', 'price' => 65, 'quantity' => 8]);
        $this->assertDatabaseHas('product_prices', ['product_id' => 'zenbru', 'market_id' => 'rdc', 'amount' => 65]);
        $this->assertDatabaseHas('product_prices', ['product_id' => 'zenbru', 'market_id' => 'usa', 'amount' => 63]);
        $this->assertDatabaseMissing('product_highlights', ['product_id' => 'zenbru', 'text' => 'Prix RDC: 45 USD']);
        $this->assertDatabaseHas('categories', ['id' => 'ventes-details', 'label' => 'Ventes détails']);

        DB::table('products')->where('id', 'ezeno-au-detail')->update(['active' => false, 'quantity' => 3]);
        $migration->up();

        $this->assertSame(6, DB::table('products')->where('category', 'ventes-details')->count());
        $this->assertDatabaseHas('products', ['id' => 'ezeno-au-detail', 'active' => false, 'quantity' => 3]);
    }

    public function test_mixed_order_keeps_set_and_retail_coffee_at_their_own_prices(): void
    {
        $this->seed(CatalogSeeder::class);
        $items = [['id' => 'zenbru', 'quantity' => 1]];
        foreach (array_keys(self::RETAIL_PRICES) as $id) {
            $items[] = ['id' => $id, 'quantity' => $id === 'cafe-zenbru-au-detail' ? 2 : 1];
        }

        $order = $this->postJson('/api/orders', [
            'market' => 'rdc',
            'items' => $items,
            'customer' => ['firstName' => 'Client de test', 'phone' => '+243 812345678', 'address1' => '1 Avenue Test'],
            'legalAccepted' => true,
        ])->assertCreated()->assertJsonPath('order.total', 210)
            ->assertJsonPath('order.totalBv', 25)->json('order');

        $orderItems = collect($order['items'])->keyBy('productId');
        $this->assertCount(7, $orderItems);
        $this->assertSame(90, $orderItems['cafe-zenbru-au-detail']['lineTotal']);
        foreach (self::RETAIL_PRICES + ['zenbru' => 65] as $id => $price) {
            $this->assertSame($price, $orderItems[$id]['unitPrice']);
        }
    }
}
