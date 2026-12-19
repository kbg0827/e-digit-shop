<?php

namespace Tests\Feature;

use Database\Seeders\CatalogSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class SeoAuditCorrectionsTest extends TestCase
{
    use RefreshDatabase;

    public function test_public_headings_and_service_links_are_available_without_javascript(): void
    {
        $this->seed(CatalogSeeder::class);
        $home = $this->get('/')->assertOk();
        $home->assertSee('<h1>Produits BZZWORLD, formations et ebooks</h1>', false)
            ->assertSee('angel-moon-480.webp', false)
            ->assertSee('fetchpriority="high"', false);
        $this->assertSame(1, preg_match_all('/<h1[ >]/', $home->getContent()));
        foreach (['formations', 'consultations', 'livres-ebooks', 'programme-bien-etre', 'conditions-utilisation'] as $path) {
            $home->assertSee('href="./'.$path.'"', false);
        }
        $consultation = $this->get('/consultation')->assertOk();
        $consultation->assertSee('<h1>Formations et consultations E-Digit Shop</h1>', false);
        $this->assertSame(1, preg_match_all('/<h1[ >]/', $consultation->getContent()));
    }

    public function test_structured_availability_follows_known_stock_and_devis_has_no_invented_offer(): void
    {
        $this->seed(CatalogSeeder::class);
        foreach ([0 => 'OutOfStock', 3 => 'InStock'] as $quantity => $availability) {
            DB::table('products')->where('id', 'alphameta')->update(['quantity' => $quantity]);
            $this->get('/produit/alpha-meta')->assertOk()
                ->assertSee('"availability":"https://schema.org/'.$availability.'"', false);
        }
        DB::table('products')->where('id', 'alphameta')->update(['quantity' => null]);
        $this->get('/produit/alpha-meta')->assertOk()->assertDontSee('"availability":', false);
        $this->get('/produit/pack-silver')->assertOk()->assertDontSee('"offers":', false);
    }

    public function test_short_product_metadata_is_specific_and_uses_live_catalog_copy(): void
    {
        $this->seed(CatalogSeeder::class);
        DB::table('products')->where('id', 'evador')->update(['short' => 'Parfum Evador de la gamme Bzzworld.']);
        $this->get('/produit/evador')->assertOk()
            ->assertSee('Evador : caractéristiques et prix | E-Digit Shop')
            ->assertSee('Parfum Evador de la gamme Bzzworld.')
            ->assertSee('Fiche, caractéristiques et tarifs selon le pays sur E-Digit Shop.');

    }
}
