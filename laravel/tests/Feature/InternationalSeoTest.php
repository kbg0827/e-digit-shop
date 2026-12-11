<?php

namespace Tests\Feature;

use App\Services\CatalogService;
use App\Support\Seo;
use Database\Seeders\CatalogSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class InternationalSeoTest extends TestCase
{
    use RefreshDatabase;

    public function test_commercial_metadata_targets_products_and_services_without_a_default_country(): void
    {
        $this->seed(CatalogSeeder::class);
        $paths = ['/', '/boutique', '/categorie/beauty', '/categorie/nutrition', '/categorie/living',
            '/categorie/packs', '/categorie/formations', '/categorie/ebooks', '/formations',
            '/livres-ebooks', '/consultations', '/consultation', '/contact', '/a-propos'];
        foreach ($paths as $path) {
            $html = $this->get($path)->assertOk()->getContent();
            preg_match('/<title>(.*?)<\/title>/s', $html, $title);
            preg_match('/<meta name="description" content="([^"]*)"/', $html, $description);
            preg_match_all('/<h1\b[^>]*>(.*?)<\/h1>/s', $html, $headings);
            $copy = html_entity_decode(strip_tags(implode(' ', [$title[1] ?? '', $description[1] ?? '', ...$headings[1]])));
            $this->assertDoesNotMatchRegularExpression('/Kinshasa|\bRDC\b|République démocratique du Congo/u', $copy, $path);
            $this->assertCount(1, $headings[1], $path);
        }
    }

    public function test_all_published_products_keep_specific_global_titles_and_original_urls(): void
    {
        $this->seed(CatalogSeeder::class);
        config()->set('seo.site_url', 'https://e-digitshop.com');
        foreach (app(CatalogService::class)->products() as $product) {
            $url = Seo::productUrl($product);
            $response = $this->get(parse_url($url, PHP_URL_PATH))->assertOk();
            $response->assertSee($product['name'].' : caractéristiques et prix | E-Digit Shop')
                ->assertSee('<link rel="canonical" href="'.$url.'">', false)
                ->assertDontSee('prix à Kinshasa | E-Digit Shop')
                ->assertDontSee('hreflang="en"', false);
        }
    }

    public function test_global_identity_preserves_real_address_and_the_region_of_reference_prices(): void
    {
        $this->seed(CatalogSeeder::class);
        $schemas = Seo::baseStructuredData();
        $this->assertSame(['Organization', 'WebSite'], array_column($schemas, '@type'));
        $this->assertSame('Kinshasa', $schemas[0]['address']['addressLocality']);
        $this->assertSame('CD', $schemas[0]['address']['addressCountry']);

        $this->get('/produit/angel-moon?market=usa')->assertOk()
            ->assertSee('"eligibleRegion":"CD"', false)
            ->assertSee('"price":"65"', false)
            ->assertSee('Le prix catalogue pour la RDC est de 65 USD par set.')
            ->assertSee('Choisissez votre pays ou tarif');
        $this->get('/contact')->assertOk()->assertSee('Avenue de la Gombe');
        $this->get('/livraison-retours')->assertOk()->assertSee('Kinshasa');
        $this->get('/consultation')->assertOk()->assertSee('Présentiel à Kinshasa');
    }

    public function test_market_selection_is_not_published_as_a_fake_language_version(): void
    {
        $this->seed(CatalogSeeder::class);
        config()->set('seo.site_url', 'https://e-digitshop.com');
        $this->get('/boutique?market=usa')->assertOk()
            ->assertSee('<link rel="canonical" href="https://e-digitshop.com/boutique">', false)
            ->assertSee('<html lang="fr">', false)
            ->assertDontSee('hreflang="en-US"', false);

        $this->get('/sitemap.xml')->assertOk()->assertDontSee('market=usa');
    }
}
