<?php

namespace Tests\Feature;

use App\Services\CatalogService;
use App\Support\Seo;
use Database\Seeders\CatalogSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class SeoRoutingTest extends TestCase
{
    use RefreshDatabase;

    public function test_every_site_page_uses_the_same_brand_icons(): void
    {
        $this->seed(CatalogSeeder::class);
        config()->set('seo.site_url', 'https://e-digitshop.com');
        $paths = ['/', '/boutique', '/categorie/nutrition', '/produit/alpha-meta',
            '/a-propos', '/contact', '/formations', '/consultations', '/consultation',
            '/livres-ebooks', '/programme-bien-etre', '/programme-bien-etre/silvienana', '/mentions-legales', '/confidentialite',
            '/conditions-vente', '/conditions-utilisation', '/cookies', '/livraison-retours',
            '/account.php', '/admin.php', '/checkout.php', '/login.php', '/register.php', '/shop-cart.php', '/404.php'];
        $expected = view('partials.favicon')->render();

        foreach ($paths as $path) {
            $response = $this->get($path)->assertStatus($path === '/404.php' ? 404 : 200);
            $response->assertSee($expected, false);
            if (! in_array($path, ['/admin.php', '/404.php'], true)) {
                $response->assertSee('aria-label="Navigation principale"', false)
                    ->assertSee('aria-controls="store-menu"', false)
                    ->assertSee('css/elegant-icons.css', false)
                    ->assertSee('css/slicknav.min.css', false)
                    ->assertSee('css/site-motion.css', false)
                    ->assertSee('class="footer"', false);
                $this->assertSame(1, substr_count($response->getContent(), 'class="header bzz-header"'), $path);
                $this->assertSame(1, substr_count($response->getContent(), 'css/style.css?'), $path);
            }
            preg_match_all('/<link\s+rel="(?:icon|apple-touch-icon)"[^>]*>/', $response->getContent(), $icons);
            $this->assertCount(4, $icons[0], $path);
            $response->assertDontSee('rel="icon" type="image/png" href="./img/logo.png"', false);
        }
    }

    public function test_local_product_search_copy_preserves_price_aliases_and_canonical(): void
    {
        $this->seed(CatalogSeeder::class);
        config()->set('seo.site_url', 'https://e-digitshop.com');
        $this->get('/produit/alpha-meta')->assertOk()
            ->assertSee('Alpha Meta : caractéristiques et prix | E-Digit Shop')
            ->assertSee('AlphaMeta')
            ->assertSee('Prix de référence de Alpha Meta')
            ->assertSee('<link rel="canonical" href="https://e-digitshop.com/produit/alpha-meta">', false);
        DB::table('product_prices')->where('product_id', 'alphameta')->where('market_id', 'rdc')->update(['amount' => 72]);
        $this->get('/produit/alpha-meta')->assertOk()->assertSee('72 USD')->assertSee('"price":"72"', false);
        $this->get('/categorie/beauty')->assertOk()->assertSee('Beauté et hygiène BZZWORLD');
    }

    public function test_training_and_guide_pages_publish_only_active_catalog_entries_in_html(): void
    {
        $this->seed(CatalogSeeder::class);
        $this->get('/formations')->assertOk()->assertSee('/produit/formation-vente-en-ligne', false)
            ->assertDontSee('href="http://localhost/produit/ebook-guide-pratique-de-la-vente-en-ligne"', false);
        $guide = collect(app(CatalogService::class)->products())->firstWhere('id', 'ebook-createur-03-montage-video');
        $this->assertIsArray($guide);
        $this->get('/livres-ebooks')->assertOk()->assertSee(Seo::productUrl($guide), false)
            ->assertSee('data-server-ebooks', false)->assertDontSee('5 USD par ebook');
        DB::table('products')->where('id', $guide['id'])->update(['active' => 0]);
        $this->get('/livres-ebooks')->assertOk()->assertDontSee(Seo::productUrl($guide), false);
        $this->get('/consultations')->assertOk()->assertSee('Conseils beauté et routine de soins');
    }

    public function test_home_shop_category_and_product_publish_html_links(): void
    {
        $this->seed(CatalogSeeder::class);

        $this->get('/')->assertOk()->assertSee('/produit/angel-moon', false)->assertSee('/categorie/nutrition', false)
            ->assertSee('id="bzz-other-products"', false)
            ->assertSee('data-edigit-project="e-house"', false)
            ->assertSee('href="https://e-house.e-digitshop.com/boutique"', false)
            ->assertSee('src="img/brand/e-house/logo-principal.png"', false);
        $this->get('/boutique')->assertOk()->assertSee('/produit/angel-moon', false)->assertSee('/categorie/nutrition', false);
        $this->get('/categorie/nutrition')->assertOk()->assertSee('/produit/', false);
        $this->get('/produit/angel-moon')->assertOk()->assertSee('"@type":"Product"', false);
    }

    public function test_duplicate_public_urls_redirect_and_missing_pages_are_404(): void
    {
        $this->seed(CatalogSeeder::class);

        $this->get('/index.php')->assertRedirect('/')->assertStatus(301);
        $this->get('/shop.php')->assertRedirect('/boutique')->assertStatus(301);
        $this->get('/product-details.php?product=angel-moon')->assertRedirect(Seo::url('produit/angel-moon'))->assertStatus(301);
        $this->get('/produit/ebook-manuel-d-accompagnement-bzzworld')->assertRedirect(Seo::url('produit/ebook-manuel-daccompagnement-bzzworld'))->assertStatus(301);
        $this->get('/produit/licences-et-credibilite-d-une-page')->assertRedirect(Seo::url('produit/licences-et-credibilite-dune-page'))->assertStatus(301);
        $this->get('/categorie/inconnue')->assertNotFound();
        $this->get('/produit/inconnu')->assertNotFound();
    }

    public function test_sitemap_only_contains_active_products_and_populated_categories(): void
    {
        $this->seed(CatalogSeeder::class);
        DB::table('products')->where('category', 'beauty')->update(['active' => 0]);

        $this->get('/sitemap.xml')->assertOk()->assertSee('/categorie/nutrition', false)->assertDontSee('/categorie/beauty', false);
        $this->get('/categorie/beauty')->assertNotFound();
    }

    public function test_site_url_is_authoritative_for_canonical_and_sitemap(): void
    {
        config()->set('seo.site_url', 'https://e-digitshop.onlinewebshop.net');

        $this->withHeader('Host', 'other.example')->get('/')->assertOk()
            ->assertSee('<link rel="canonical" href="https://e-digitshop.onlinewebshop.net/">', false)
            ->assertDontSee('<link rel="canonical" href="http://other.example/', false);
        $this->get('/sitemap.xml')->assertOk()->assertSee('https://e-digitshop.onlinewebshop.net/', false);
    }

    public function test_non_production_pages_are_noindex(): void
    {
        $this->get('/')->assertOk()->assertHeader('X-Robots-Tag', 'noindex, follow')
            ->assertSee('<meta name="robots" content="noindex,follow">', false);
        $this->get('/robots.txt')->assertOk()->assertSee('Disallow: /');
    }

    public function test_production_domain_switch_updates_canonical_sitemap_and_robots(): void
    {
        app()->detectEnvironment(static fn (): string => 'production');
        config()->set('app.env', 'production');
        config()->set('seo.site_url', 'https://e-digit.com');

        $this->get('/')->assertOk()
            ->assertSee('<link rel="canonical" href="https://e-digit.com/">', false)
            ->assertSee('<meta name="robots" content="index,follow">', false)
            ->assertHeaderMissing('X-Robots-Tag');
        $this->get('/sitemap.xml')->assertOk()->assertSee('<loc>https://e-digit.com/</loc>', false);
        $this->get('/robots.txt')->assertOk()->assertSee('Allow: /')->assertSee('Sitemap: https://e-digit.com/sitemap.xml');
    }

    public function test_product_slug_stays_stable_after_catalog_name_edit(): void
    {
        $this->seed(CatalogSeeder::class);
        $catalog = app(CatalogService::class);
        $product = collect($catalog->products())->firstWhere('id', 'angel-moon');
        $this->assertIsArray($product);
        $this->assertSame('angel-moon', $product['slug']);

        $catalog->upsertProduct(array_merge($product, ['name' => 'Angel Moon Nouvelle Présentation']));

        $this->assertSame('angel-moon', DB::table('products')->where('id', 'angel-moon')->value('slug'));
        $this->get('/produit/angel-moon')->assertOk()->assertSee('Angel Moon Nouvelle Présentation');
        $this->get('/sitemap.xml')->assertOk()->assertSee('/produit/angel-moon', false)->assertDontSee('/produit/angel-moon-nouvelle-presentation', false);
    }

    public function test_product_offer_uses_the_displayed_rdc_price_and_currency(): void
    {
        $this->seed(CatalogSeeder::class);
        $product = collect(app(CatalogService::class)->products())->firstWhere('slug', 'alpha-meta');
        $this->assertIsArray($product);

        $response = $this->get('/produit/alpha-meta')->assertOk();
        $this->assertGreaterThan(0, preg_match_all('#<script type="application/ld\+json"[^>]*>(.*?)</script>#s', $response->getContent(), $matches));
        $schemas = array_map(static fn (string $json): ?array => json_decode($json, true), $matches[1]);
        $schema = collect($schemas)->firstWhere('@type', 'Product');
        $this->assertIsArray($schema);
        $this->assertEquals((float) ($product['prices']['rdc'] ?? $product['price']), (float) $schema['offers']['price']);
        $this->assertSame($product['priceCurrency'], $schema['offers']['priceCurrency']);
        $response->assertSee(Seo::productPriceLabel($product));
    }
}
