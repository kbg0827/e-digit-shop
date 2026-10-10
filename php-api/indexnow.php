<?php

declare(strict_types=1);

require_once __DIR__ . '/catalog.php';
require_once __DIR__ . '/../includes/product-slug.php';

const INDEXNOW_SITE = 'https://e-digitshop.onlinewebshop.net';
const INDEXNOW_KEY = '8f7ac89f8acd92a59600398ea00276a09b86b6383b29774635d4910cce5255e3';
const INDEXNOW_ENDPOINT = 'https://api.indexnow.org/indexnow';

function indexnow_key_url(): string
{
    return INDEXNOW_SITE . '/' . INDEXNOW_KEY . '.txt';
}

function indexnow_public_urls(array $urls): array
{
    $staticPaths = [
        '/', '/boutique', '/a-propos', '/formations', '/consultations',
        '/consultation', '/livres-ebooks', '/annonces', '/contact',
        '/livraison-retours', '/mentions-legales', '/confidentialite',
        '/conditions-vente', '/conditions-utilisation', '/cookies',
    ];
    $valid = [];
    foreach ($urls as $url) {
        if (!is_string($url)) {
            continue;
        }
        $parts = parse_url($url);
        if (!is_array($parts)
            || ($parts['scheme'] ?? '') !== 'https'
            || ($parts['host'] ?? '') !== 'e-digitshop.onlinewebshop.net'
            || isset($parts['port']) || isset($parts['user']) || isset($parts['pass'])
            || isset($parts['query']) || isset($parts['fragment'])) {
            continue;
        }
        $path = $parts['path'] ?? '/';
        if (!in_array($path, $staticPaths, true)
            && preg_match('#^/(?:produit|categorie)/[a-z0-9-]+$#D', $path) !== 1) {
            continue;
        }
        $valid[INDEXNOW_SITE . $path] = true;
    }

    return array_keys($valid);
}

function indexnow_catalog_change_urls(array $before, array $after): array
{
    $oldProducts = [];
    foreach ($before['products'] ?? [] as $product) {
        if (!empty($product['active'])) {
            $oldProducts[(string) ($product['id'] ?? '')] = $product;
        }
    }
    $newProducts = [];
    foreach ($after['products'] ?? [] as $product) {
        if (!empty($product['active'])) {
            $newProducts[(string) ($product['id'] ?? '')] = $product;
        }
    }

    $urls = [];
    foreach (array_unique(array_merge(array_keys($oldProducts), array_keys($newProducts))) as $id) {
        $old = $oldProducts[$id] ?? null;
        $new = $newProducts[$id] ?? null;
        if ($old === $new) {
            continue;
        }
        foreach ([$old, $new] as $product) {
            if (!is_array($product)) {
                continue;
            }
            $urls[] = INDEXNOW_SITE . '/produit/' . edigit_product_slug($product);
            $urls[] = INDEXNOW_SITE . '/categorie/' . (string) ($product['category'] ?? '');
        }
    }

    $oldCategories = indexnow_published_categories($before);
    $newCategories = indexnow_published_categories($after);
    foreach (array_unique(array_merge(array_keys($oldCategories), array_keys($newCategories))) as $id) {
        if (($oldCategories[$id] ?? null) !== ($newCategories[$id] ?? null)) {
            $urls[] = INDEXNOW_SITE . '/categorie/' . $id;
            foreach (array_merge(array_values($oldProducts), array_values($newProducts)) as $product) {
                if ((string) ($product['category'] ?? '') === $id) {
                    $urls[] = INDEXNOW_SITE . '/produit/' . edigit_product_slug($product);
                }
            }
        }
    }

    if ($urls === []) {
        return [];
    }
    $urls[] = INDEXNOW_SITE . '/';
    $urls[] = INDEXNOW_SITE . '/boutique';

    return indexnow_public_urls($urls);
}

function indexnow_published_categories(array $catalog): array
{
    $published = [];
    foreach ($catalog['products'] ?? [] as $product) {
        if (!empty($product['active'])) {
            $published[(string) ($product['category'] ?? '')] = true;
        }
    }
    $categories = [];
    foreach ($catalog['categories'] ?? [] as $category) {
        $id = (string) ($category['id'] ?? '');
        if (isset($published[$id]) && preg_match('/^[a-z0-9-]{1,120}$/D', $id) === 1) {
            $categories[$id] = (string) ($category['label'] ?? '');
        }
    }

    return $categories;
}

function indexnow_sitemap_urls(string $xml): array
{
    $previous = libxml_use_internal_errors(true);
    try {
        $sitemap = simplexml_load_string($xml, SimpleXMLElement::class, LIBXML_NONET);
        if ($sitemap === false || $sitemap->getName() !== 'urlset') {
            throw new RuntimeException('Sitemap XML invalide.');
        }
        $locations = $sitemap->xpath('//*[local-name()="url"]/*[local-name()="loc"]');
        if ($locations === false || $locations === []) {
            throw new RuntimeException('Sitemap sans URL.');
        }
        $rawUrls = array_map(static fn(SimpleXMLElement $location): string => trim((string) $location), $locations);
        $urls = indexnow_public_urls($rawUrls);
        if (count($urls) !== count($rawUrls) || count($urls) > 10000) {
            throw new RuntimeException('Sitemap avec URL non publique, dupliquée ou trop nombreuses.');
        }

        return $urls;
    } finally {
        libxml_clear_errors();
        libxml_use_internal_errors($previous);
    }
}

function indexnow_payload(array $urls): array
{
    $valid = indexnow_public_urls($urls);
    if ($valid === [] || count($valid) !== count($urls) || count($valid) > 10000) {
        throw new InvalidArgumentException('Liste IndexNow invalide.');
    }

    return [
        'host' => 'e-digitshop.onlinewebshop.net',
        'key' => INDEXNOW_KEY,
        'keyLocation' => indexnow_key_url(),
        'urlList' => $valid,
    ];
}

function indexnow_http_request(string $url, ?string $body = null): array
{
    $headers = ['User-Agent: E-Digit-Shop-IndexNow/1.0'];
    if ($body !== null) {
        $headers[] = 'Content-Type: application/json; charset=utf-8';
    }
    if (function_exists('curl_init')) {
        $handle = curl_init($url);
        if ($handle === false) {
            throw new RuntimeException('Transport HTTPS indisponible.');
        }
        curl_setopt_array($handle, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_FOLLOWLOCATION => false,
            CURLOPT_CONNECTTIMEOUT => 3,
            CURLOPT_TIMEOUT => 8,
            CURLOPT_HTTPHEADER => $headers,
            CURLOPT_SSL_VERIFYPEER => true,
            CURLOPT_SSL_VERIFYHOST => 2,
        ]);
        if ($body !== null) {
            curl_setopt($handle, CURLOPT_POST, true);
            curl_setopt($handle, CURLOPT_POSTFIELDS, $body);
        }
        $response = curl_exec($handle);
        $status = (int) curl_getinfo($handle, CURLINFO_RESPONSE_CODE);
        curl_close($handle);
        if (!is_string($response)) {
            throw new RuntimeException('Requête HTTPS IndexNow échouée.');
        }

        return ['status' => $status, 'body' => $response];
    }

    $context = stream_context_create([
        'http' => [
            'method' => $body === null ? 'GET' : 'POST',
            'header' => implode("\r\n", $headers),
            'content' => $body ?? '',
            'timeout' => 8,
            'follow_location' => 0,
            'ignore_errors' => true,
        ],
        'ssl' => ['verify_peer' => true, 'verify_peer_name' => true],
    ]);
    $response = @file_get_contents($url, false, $context);
    if (!is_string($response)) {
        throw new RuntimeException('Requête HTTPS IndexNow échouée.');
    }
    $statusLine = $http_response_header[0] ?? '';
    if (preg_match('#^HTTP/\S+\s+(\d{3})#', $statusLine, $match) !== 1) {
        throw new RuntimeException('Réponse HTTP IndexNow invalide.');
    }

    return ['status' => (int) $match[1], 'body' => $response];
}

function indexnow_submit(array $urls, ?callable $request = null): int
{
    $body = json_encode(indexnow_payload($urls), JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR);
    $response = ($request ?? 'indexnow_http_request')(INDEXNOW_ENDPOINT, $body);

    return (int) ($response['status'] ?? 0);
}

function indexnow_notify_catalog_change(array $before, array $after): void
{
    try {
        if (!app_config()['is_prod'] || rtrim((string) app_config()['seo_url'], '/') !== INDEXNOW_SITE) {
            return;
        }
        $urls = indexnow_catalog_change_urls($before, $after);
        if ($urls === []) {
            return;
        }
        $status = indexnow_submit($urls);
        if (!in_array($status, [200, 202], true)) {
            error_log('[indexnow] Envoi non accepté (HTTP ' . $status . ', ' . count($urls) . ' URL).');
        }
    } catch (Throwable $exception) {
        // An external indexing service must never roll back a committed catalogue change.
        error_log('[indexnow] Envoi échoué (' . get_class($exception) . ').');
    }
}

function indexnow_catalog_snapshot(PDO $pdo): ?array
{
    try {
        if (!app_config()['is_prod'] || rtrim((string) app_config()['seo_url'], '/') !== INDEXNOW_SITE) {
            return null;
        }

        return catalog_payload($pdo);
    } catch (Throwable $exception) {
        error_log('[indexnow] Lecture du catalogue échouée (' . get_class($exception) . ').');

        return null;
    }
}

function indexnow_notify_after_catalog_change(PDO $pdo, ?array $before): void
{
    if ($before === null) {
        return;
    }
    $after = indexnow_catalog_snapshot($pdo);
    if ($after !== null) {
        indexnow_notify_catalog_change($before, $after);
    }
}
