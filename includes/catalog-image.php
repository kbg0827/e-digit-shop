<?php
declare(strict_types=1);

require_once __DIR__ . '/seo.php';
require_once __DIR__ . '/../php-api/catalog.php';

function edigit_catalog_image_attributes(array $product, string $sizes): string
{
    $path = catalog_public_url((string) ($product['image'] ?? ''), true);
    $src = str_starts_with($path, 'https://') ? $path : edigit_url($path ?: 'img/logo.png');
    $responsive = '';
    if (preg_match('#^(?:\./)?img/products/([a-z0-9-]+)\.jpg$#D', $path, $match)) {
        $prefix = 'img/products/optimized/' . $match[1] . '-';
        $variants = [];
        foreach ([320, 640, 960] as $width) {
            $file = $prefix . $width . '.webp';
            if (is_file(dirname(__DIR__) . '/' . $file)) {
                $variants[] = edigit_url($file) . ' ' . $width . 'w';
                if ($width === 640) $src = edigit_url($file);
            }
        }
        if ($variants !== []) {
            $responsive = ' srcset="' . htmlspecialchars(implode(', ', $variants), ENT_QUOTES, 'UTF-8')
                . '" sizes="' . htmlspecialchars($sizes, ENT_QUOTES, 'UTF-8') . '"';
        }
    }
    return 'src="' . htmlspecialchars($src, ENT_QUOTES, 'UTF-8') . '"' . $responsive;
}
