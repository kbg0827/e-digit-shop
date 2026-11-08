<?php

declare(strict_types=1);

require_once __DIR__ . '/security.php';
require_once __DIR__ . '/../php-api/config.php';
require_once __DIR__ . '/product-slug.php';

function edigit_site_url(): string
{
    static $baseUrl = null;
    if (is_string($baseUrl)) {
        return $baseUrl;
    }

    $configuredUrl = app_config()['seo_url'] ?? '';
    if (is_string($configuredUrl) && trim($configuredUrl) !== '') {
        $baseUrl = rtrim(trim($configuredUrl), '/');
        return $baseUrl;
    }

    $host = $_SERVER['HTTP_HOST'] ?? 'localhost';
    $https = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
        || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https');
    $scheme = $https ? 'https' : 'http';
    $basePath = rtrim(str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '/')), '/');
    if ($basePath === '' || $basePath === '.') {
        $basePath = '';
    }
    $baseUrl = $scheme . '://' . $host . $basePath;
    return $baseUrl;
}

function edigit_url(string $path = ''): string
{
    $base = edigit_site_url();
    $path = trim($path);
    if ($path === '' || $path === '/' || $path === './index.php' || $path === 'index.php') {
        return $base . '/';
    }
    $path = preg_replace('#^\./#', '', $path) ?? $path;
    return $base . '/' . ltrim($path, '/');
}

function edigit_asset(string $path): string
{
    return edigit_url($path);
}

function edigit_current_path(): string
{
    $script = basename($_SERVER['SCRIPT_NAME'] ?? 'index.php');
    if ($script === 'index.php') {
        return '/';
    }
    return $script;
}

function edigit_json_ld(array $data): string
{
    return (string) json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_INVALID_UTF8_SUBSTITUTE);
}

function edigit_base_structured_data(): array
{
    $url = edigit_url('/');
    $logo = edigit_url('img/icons/icon-512.png');
    $searchUrl = edigit_url('boutique') . '?search={search_term_string}';
    $address = [
        '@type' => 'PostalAddress',
        'streetAddress' => 'Avenue de la Gombe N°03 bis, Commune de la Gombe, en face du Lycée français',
        'addressLocality' => 'Kinshasa',
        'addressCountry' => 'CD',
    ];

    return [
        [
            '@context' => 'https://schema.org',
            '@type' => 'Organization',
            '@id' => $url . '#organization',
            'name' => 'E-Digit Shop',
            'legalName' => 'E-digit Distributions Inc.',
            'url' => $url,
            'logo' => $logo,
            'email' => 'centreeaide@gmail.com',
            'telephone' => '+243849268413',
            'address' => $address,
            'sameAs' => [
                'https://wa.me/243849268413',
            ],
        ],
        [
            '@context' => 'https://schema.org',
            '@type' => 'LocalBusiness',
            '@id' => $url . '#localbusiness',
            'name' => 'E-Digit Shop',
            'legalName' => 'E-digit Distributions Inc.',
            'url' => $url,
            'image' => $logo,
            'logo' => $logo,
            'telephone' => '+243849268413',
            'email' => 'centreeaide@gmail.com',
            'priceRange' => '$$',
            'address' => $address,
            'areaServed' => [
                '@type' => 'Country',
                'name' => 'République démocratique du Congo',
            ],
            'sameAs' => [
                'https://wa.me/243849268413',
            ],
        ],
        [
            '@context' => 'https://schema.org',
            '@type' => 'WebSite',
            '@id' => $url . '#website',
            'name' => 'E-Digit Shop',
            'url' => $url,
            'publisher' => [
                '@id' => $url . '#organization',
            ],
            'inLanguage' => 'fr',
            'potentialAction' => [
                '@type' => 'SearchAction',
                'target' => $searchUrl,
                'query-input' => 'required name=search_term_string',
            ],
        ],
    ];
}

function edigit_breadcrumb_schema(array $items): array
{
    $position = 1;
    $schemaItems = [];
    foreach ($items as $name => $url) {
        $schemaItems[] = [
            '@type' => 'ListItem',
            'position' => $position++,
            'name' => (string) $name,
            'item' => edigit_url((string) $url),
        ];
    }

    return [
        '@context' => 'https://schema.org',
        '@type' => 'BreadcrumbList',
        'itemListElement' => $schemaItems,
    ];
}

function edigit_render_seo(array $seo): void
{
    $title = (string) ($seo['title'] ?? 'E-Digit shop');
    $description = (string) ($seo['description'] ?? app_config()['seo_default_description']);
    $keywords = (string) ($seo['keywords'] ?? 'E-Digit Shop, boutique en ligne RDC, produits bien-être RDC, Bzzworld Kinshasa, formations digitales RDC, ebooks, consultations, accompagnement business');
    $path = (string) ($seo['path'] ?? edigit_current_path());
    $canonical = (string) ($seo['canonical'] ?? edigit_url($path));
    $robots = (string) ($seo['robots'] ?? 'index,follow');
    $requestPath = parse_url((string) ($_SERVER['REQUEST_URI'] ?? ''), PHP_URL_PATH) ?: '/';
    $requestQuery = parse_url((string) ($_SERVER['REQUEST_URI'] ?? ''), PHP_URL_QUERY);
    if (!app_config()['is_prod'] || ($requestQuery !== null && $requestQuery !== '' && preg_match('#^/(?:boutique|categorie/[a-z0-9-]+)/?$#', $requestPath))) {
        $robots = 'noindex,follow';
    }
    $type = (string) ($seo['type'] ?? 'website');
    $image = (string) ($seo['image'] ?? edigit_url('img/brand/e-digit-brand-hero.png'));
    $ogTitle = (string) ($seo['ogTitle'] ?? $title);
    $ogDescription = (string) ($seo['ogDescription'] ?? $description);
    $twitterCard = (string) ($seo['twitterCard'] ?? 'summary_large_image');
    $googleVerification = getenv('GOOGLE_SITE_VERIFICATION');
    $structuredData = $seo['structuredData'] ?? [];
    if (!is_array($structuredData)) {
        $structuredData = [];
    }

    $structuredData = array_merge(edigit_base_structured_data(), $structuredData);
    ?>
    <?php if (!in_array(basename($_SERVER['SCRIPT_NAME'] ?? ''), ['product-details.php', '404.php'], true)): ?>
    <base href="<?= htmlspecialchars(edigit_url('/'), ENT_QUOTES, 'UTF-8') ?>">
    <?php endif; ?>
    <meta name="edigit-server-seo" content="1">
    <meta name="description" content="<?= htmlspecialchars($description, ENT_QUOTES, 'UTF-8') ?>">
    <meta name="keywords" content="<?= htmlspecialchars($keywords, ENT_QUOTES, 'UTF-8') ?>">
    <meta name="robots" content="<?= htmlspecialchars($robots, ENT_QUOTES, 'UTF-8') ?>">
    <?php if (is_string($googleVerification) && trim($googleVerification) !== ''): ?>
    <meta name="google-site-verification" content="<?= htmlspecialchars(trim($googleVerification), ENT_QUOTES, 'UTF-8') ?>">
    <?php endif; ?>
    <link rel="canonical" href="<?= htmlspecialchars($canonical, ENT_QUOTES, 'UTF-8') ?>">
    <link rel="icon" type="image/png" sizes="32x32" href="<?= htmlspecialchars(edigit_asset('img/icons/favicon-32.png'), ENT_QUOTES, 'UTF-8') ?>">
    <link rel="apple-touch-icon" sizes="180x180" href="<?= htmlspecialchars(edigit_asset('img/icons/apple-touch-icon.png'), ENT_QUOTES, 'UTF-8') ?>">
    <link rel="manifest" href="<?= htmlspecialchars(edigit_asset('manifest.webmanifest'), ENT_QUOTES, 'UTF-8') ?>">
    <meta name="theme-color" content="#061225">
    <meta property="og:locale" content="fr_FR">
    <meta property="og:site_name" content="E-Digit shop">
    <meta property="og:type" content="<?= htmlspecialchars($type, ENT_QUOTES, 'UTF-8') ?>">
    <meta property="og:title" content="<?= htmlspecialchars($ogTitle, ENT_QUOTES, 'UTF-8') ?>">
    <meta property="og:description" content="<?= htmlspecialchars($ogDescription, ENT_QUOTES, 'UTF-8') ?>">
    <meta property="og:url" content="<?= htmlspecialchars($canonical, ENT_QUOTES, 'UTF-8') ?>">
    <meta property="og:image" content="<?= htmlspecialchars($image, ENT_QUOTES, 'UTF-8') ?>">
    <meta name="twitter:card" content="<?= htmlspecialchars($twitterCard, ENT_QUOTES, 'UTF-8') ?>">
    <meta name="twitter:title" content="<?= htmlspecialchars($ogTitle, ENT_QUOTES, 'UTF-8') ?>">
    <meta name="twitter:description" content="<?= htmlspecialchars($ogDescription, ENT_QUOTES, 'UTF-8') ?>">
    <meta name="twitter:image" content="<?= htmlspecialchars($image, ENT_QUOTES, 'UTF-8') ?>">

    <title><?= htmlspecialchars($title, ENT_QUOTES, 'UTF-8') ?></title>
    <?php foreach ($structuredData as $data): ?>
    <script type="application/ld+json" nonce="<?= edigit_csp_nonce() ?>"><?= edigit_json_ld($data) ?></script>
    <?php endforeach; ?>
    <script defer src="<?= htmlspecialchars(edigit_asset('js/meta-pixel.js?v=20261108-pixel1'), ENT_QUOTES, 'UTF-8') ?>"></script>
    <script defer src="<?= htmlspecialchars(edigit_asset('js/pwa.js'), ENT_QUOTES, 'UTF-8') ?>"></script>
    <script defer src="<?= htmlspecialchars(edigit_asset('js/analytics.js?v=20260920'), ENT_QUOTES, 'UTF-8') ?>"></script>
    <?php
}
