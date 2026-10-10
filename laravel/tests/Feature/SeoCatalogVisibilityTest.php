<?php

namespace Tests\Feature;

use App\Support\Seo;
use Database\Seeders\CatalogSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class SeoCatalogVisibilityTest extends TestCase
{
    use RefreshDatabase;

    public function test_empty_catalog_does_not_publish_seed_products(): void
    {
        $this->get('/sitemap.xml')->assertOk()->assertDontSee('/produit/', false);
        $this->get('/sitemap.php')->assertStatus(301)->assertRedirect('/sitemap.xml');
        $this->get('/produit/angel-moon')->assertNotFound();
        $this->get('/product-details.php?product=angel-moon')->assertNotFound();
        $this->assertDatabaseCount('products', 0);
    }

    public function test_inactive_catalog_is_absent_from_sitemap_and_product_pages(): void
    {
        $this->seed(CatalogSeeder::class);
        DB::table('products')->update(['active' => 0]);
        $count = DB::table('products')->count();
        $this->assertGreaterThan(0, $count);

        $this->get('/sitemap.xml')->assertOk()->assertDontSee('/produit/', false);
        $this->get('/produit/angel-moon')->assertNotFound();
        $this->get('/product-details.php?product=angel-moon')->assertNotFound();
        $this->assertDatabaseCount('products', $count);
        $this->assertSame(0, DB::table('products')->where('active', 1)->count());
    }

    public function test_active_database_product_is_published(): void
    {
        $this->seed(CatalogSeeder::class);

        $this->get('/sitemap.xml')->assertOk()->assertSee('/produit/angel-moon', false);
        $this->get('/produit/angel-moon')->assertOk()->assertSee('Angel Moon');
        $this->get('/product-details.php?product=angel-moon')->assertStatus(301)->assertRedirect(Seo::url('produit/angel-moon'));
    }
}
