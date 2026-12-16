<?php

namespace App\Support;

use App\Services\CatalogService;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpFoundation\Response as HttpResponse;

final class SeoPages
{
    private const HISTORIC_PRODUCT_SLUGS = [
        'ebook-manuel-d-accompagnement-bzzworld' => 'ebook-manuel-daccompagnement-bzzworld',
        'licences-et-credibilite-d-une-page' => 'licences-et-credibilite-dune-page',
    ];

    public function home(CatalogService $catalog): Response
    {
        $payload = $catalog->payload();

        return Seo::page('pages.index', [
            'products' => $payload['products'],
            'categories' => $this->activeCategories($payload),
        ]);
    }

    public function shop(CatalogService $catalog): Response
    {
        $payload = $catalog->payload();

        return Seo::page('pages.shop', [
            'products' => $payload['products'],
            'categories' => $this->activeCategories($payload),
        ]);
    }

    public function category(CatalogService $catalog, string $slug): Response
    {
        $payload = $catalog->payload();
        $categories = $this->activeCategories($payload);
        foreach ($categories as $category) {
            if ((string) $category['id'] === $slug) {
                $products = array_values(array_filter($payload['products'], static fn (array $product): bool => (string) ($product['category'] ?? '') === $slug));

                return Seo::page('pages.category', [
                    'category' => $category,
                    'products' => $products,
                    'categories' => $categories,
                ]);
            }
        }

        return $this->notFound();
    }

    public function legacyProduct(CatalogService $catalog): HttpResponse
    {
        $slug = request()->query('product', '');

        return $this->product($catalog, is_string($slug) ? $slug : '');
    }

    public function product(CatalogService $catalog, string $slug): HttpResponse
    {
        if (! preg_match('/^[a-z0-9-]{1,160}$/D', $slug)) {
            return $this->notFound();
        }

        $payload = $catalog->payload();
        $products = $payload['products'];
        $lookupSlug = self::HISTORIC_PRODUCT_SLUGS[$slug] ?? $slug;
        foreach ($products as $product) {
            $canonicalSlug = (string) ($product['slug'] ?? Seo::slug((string) ($product['name'] ?? '')));
            if (($product['id'] ?? '') === $lookupSlug || $canonicalSlug === $lookupSlug) {
                if ($slug !== $canonicalSlug || request()->is('product-details.php')) {
                    return redirect()->to(Seo::productUrl($product), 301);
                }

                return Seo::page('pages.product-details', [
                    'product' => $product,
                    'products' => $products,
                    'markets' => $payload['markets'],
                    'categories' => $this->activeCategories($payload),
                ]);
            }
        }

        return $this->notFound();
    }

    public function wellnessPrograms(): Response
    {
        $programs = DB::table('wellness_programs')
            ->where('published', true)
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get()
            ->map(fn (object $program): array => $this->decodeWellnessProgram($program))
            ->all();

        return Seo::page('pages.wellness-programs', ['programs' => $programs]);
    }

    public function wellnessProgram(string $slug): HttpResponse
    {
        $program = DB::table('wellness_programs')
            ->where('slug', $slug)
            ->where('published', true)
            ->first();

        if (! $program) {
            return $this->notFound();
        }

        return Seo::page('pages.wellness-program', [
            'program' => $this->decodeWellnessProgram($program),
        ]);
    }

    public function sitemap(CatalogService $catalog): Response
    {
        $payload = $catalog->payload();
        $paths = [
            ['path' => '/', 'priority' => '1.0', 'changefreq' => 'weekly'],
            ['path' => '/boutique', 'priority' => '0.9', 'changefreq' => 'weekly'],
            ['path' => '/a-propos', 'priority' => '0.7', 'changefreq' => 'monthly'],
            ['path' => '/formations', 'priority' => '0.8', 'changefreq' => 'weekly'],
            ['path' => '/consultations', 'priority' => '0.8', 'changefreq' => 'weekly'],
            ['path' => '/consultation', 'priority' => '0.7', 'changefreq' => 'monthly'],
            ['path' => '/livres-ebooks', 'priority' => '0.8', 'changefreq' => 'weekly'],
            ['path' => '/programme-bien-etre', 'priority' => '0.9', 'changefreq' => 'weekly'],
            ['path' => '/contact', 'priority' => '0.7', 'changefreq' => 'monthly'],
            ['path' => '/livraison-retours', 'priority' => '0.5', 'changefreq' => 'monthly'],
        ];
        foreach (DB::table('wellness_programs')->where('published', true)->orderBy('sort_order')->get(['slug']) as $program) {
            $paths[] = ['path' => '/programme-bien-etre/'.rawurlencode((string) $program->slug), 'priority' => '0.8', 'changefreq' => 'monthly'];
        }
        foreach (['mentions-legales', 'confidentialite', 'conditions-vente', 'conditions-utilisation', 'cookies'] as $legalPath) {
            $paths[] = ['path' => '/'.$legalPath, 'priority' => '0.4', 'changefreq' => 'yearly'];
        }
        foreach ($this->activeCategories($payload) as $category) {
            $paths[] = ['path' => '/categorie/'.rawurlencode((string) $category['id']), 'priority' => '0.8', 'changefreq' => 'weekly'];
        }
        foreach ($payload['products'] as $product) {
            $paths[] = [
                'path' => '/produit/'.rawurlencode((string) ($product['slug'] ?? Seo::slug((string) ($product['name'] ?? $product['id'] ?? 'produit')))),
                'priority' => '0.8',
                'changefreq' => 'weekly',
            ];
        }

        $xml = "<?xml version=\"1.0\" encoding=\"UTF-8\"?>\n<urlset xmlns=\"http://www.sitemaps.org/schemas/sitemap/0.9\">\n";
        foreach ($paths as $entry) {
            $url = htmlspecialchars(rtrim(Seo::url('/'), '/').$entry['path'], ENT_XML1 | ENT_QUOTES, 'UTF-8');
            $xml .= "  <url><loc>{$url}</loc><changefreq>{$entry['changefreq']}</changefreq><priority>{$entry['priority']}</priority></url>\n";
        }
        $xml .= "</urlset>\n";

        return response($xml, 200)->header('Content-Type', 'application/xml; charset=utf-8');
    }

    public function robots(): Response
    {
        if (! app()->environment('production')) {
            return response("User-agent: *\nDisallow: /\n", 200)->header('Content-Type', 'text/plain; charset=utf-8');
        }

        $lines = ['User-agent: *', 'Allow: /'];
        foreach (['/api/', '/admin/', '/admin.php', '/account.php', '/login.php', '/register.php', '/shop-cart.php', '/checkout.php', '/php-api/'] as $path) {
            $lines[] = 'Disallow: '.$path;
        }
        $lines[] = 'Sitemap: '.Seo::url('sitemap.xml');

        return response(implode("\n", $lines)."\n", 200)->header('Content-Type', 'text/plain; charset=utf-8');
    }

    public function notFound(): Response
    {
        return Seo::page('pages.404', [], 404);
    }

    private function decodeWellnessProgram(object $program): array
    {
        $data = (array) $program;
        foreach (['objectives', 'benefits', 'schedule', 'recommendations', 'support_products', 'gallery'] as $field) {
            $data[$field === 'support_products' ? 'supportProducts' : $field] = json_decode((string) ($data[$field] ?? '[]'), true, 512, JSON_THROW_ON_ERROR);
            if ($field === 'support_products') {
                unset($data[$field]);
            }
        }
        $data['imageAlt'] = (string) ($data['image_alt'] ?? '');
        unset($data['image_alt']);
        $data['sortOrder'] = (int) ($data['sort_order'] ?? 0);

        return $data;
    }

    private function activeCategories(array $payload): array
    {
        $publishedIds = [];
        foreach ($payload['products'] as $product) {
            $publishedIds[(string) ($product['category'] ?? '')] = true;
        }

        return array_values(array_filter($payload['categories'], static fn (array $category): bool => isset($publishedIds[(string) ($category['id'] ?? '')])));
    }
}
