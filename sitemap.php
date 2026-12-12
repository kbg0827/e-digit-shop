<?php

declare(strict_types=1);

require_once __DIR__ . '/php-api/catalog.php';
require_once __DIR__ . '/includes/seo.php';
$paths = [
    ['path' => '/', 'priority' => '1.0', 'changefreq' => 'weekly'],
    ['path' => '/boutique', 'priority' => '0.9', 'changefreq' => 'weekly'],
    ['path' => '/a-propos', 'priority' => '0.7', 'changefreq' => 'monthly'],
    ['path' => '/formations', 'priority' => '0.8', 'changefreq' => 'weekly'],
    ['path' => '/consultations', 'priority' => '0.8', 'changefreq' => 'weekly'],
    ['path' => '/consultation', 'priority' => '0.7', 'changefreq' => 'monthly'],
    ['path' => '/livres-ebooks', 'priority' => '0.8', 'changefreq' => 'weekly'],
    ['path' => '/annonces', 'priority' => '0.9', 'changefreq' => 'weekly'],
    ['path' => '/contact', 'priority' => '0.7', 'changefreq' => 'monthly'],
    ['path' => '/livraison-retours', 'priority' => '0.5', 'changefreq' => 'monthly'],
    ['path' => '/mentions-legales', 'priority' => '0.4', 'changefreq' => 'yearly'],
    ['path' => '/confidentialite', 'priority' => '0.4', 'changefreq' => 'yearly'],
    ['path' => '/conditions-vente', 'priority' => '0.4', 'changefreq' => 'yearly'],
    ['path' => '/conditions-utilisation', 'priority' => '0.4', 'changefreq' => 'yearly'],
    ['path' => '/cookies', 'priority' => '0.4', 'changefreq' => 'yearly'],
];

try {
    $catalog = catalog_payload(db());
} catch (Throwable $exception) {
    error_log('[sitemap] ' . $exception->getMessage());
    $catalog = load_seed_catalog();
    $catalog['products'] = array_map(
        static fn(array $product, int $index): array => normalize_product($product, $index * 10),
        $catalog['products'],
        array_keys($catalog['products'])
    );
}

$publishedCategoryIds = [];
foreach ($catalog['products'] as $product) {
    if (empty($product['active'])) {
        continue;
    }
    $publishedCategoryIds[(string) ($product['category'] ?? '')] = true;
    $paths[] = [
        'path' => '/produit/' . rawurlencode(edigit_product_slug($product)),
        'priority' => '0.8',
        'changefreq' => 'weekly',
    ];
}
foreach ($catalog['categories'] as $category) {
    $id = (string) ($category['id'] ?? '');
    if (!isset($publishedCategoryIds[$id]) || preg_match('/^[a-z0-9-]{1,120}$/D', $id) !== 1) {
        continue;
    }
    $paths[] = [
        'path' => '/categorie/' . rawurlencode($id),
        'priority' => '0.8',
        'changefreq' => 'weekly',
    ];
}

header('Content-Type: application/xml; charset=utf-8');
echo "<?xml version=\"1.0\" encoding=\"UTF-8\"?>\n";
echo "<urlset xmlns=\"http://www.sitemaps.org/schemas/sitemap/0.9\">\n";
foreach ($paths as $entry) {
    $url = htmlspecialchars(edigit_url($entry['path']), ENT_XML1 | ENT_QUOTES, 'UTF-8');
    $changefreq = htmlspecialchars($entry['changefreq'], ENT_XML1 | ENT_QUOTES, 'UTF-8');
    $priority = htmlspecialchars($entry['priority'], ENT_XML1 | ENT_QUOTES, 'UTF-8');
    $lastmod = \App\Support\AgentReadiness::lastmod($entry['path'], (string) getenv('EDIGIT_AGENT_LASTMOD_JSON'));
    echo "  <url><loc>{$url}</loc>{$lastmod}<changefreq>{$changefreq}</changefreq><priority>{$priority}</priority></url>\n";
}
echo "</urlset>\n";
