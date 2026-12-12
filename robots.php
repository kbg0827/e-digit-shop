<?php

declare(strict_types=1);

require_once __DIR__ . '/includes/seo.php';

header('Content-Type: text/plain; charset=utf-8');
if (!app_config()['is_prod']) {
    echo "User-agent: *\nDisallow: /\n";
    exit;
}

echo "User-agent: *\nContent-Signal: search=yes, ai-train=no\n";
echo "Allow: /\n";
foreach (['/api/', '/admin/', '/admin.php', '/cart/', '/checkout/', '/account/', '/login/', '/account.php', '/login.php', '/register.php', '/shop-cart.php', '/checkout.php', '/php-api/'] as $path) {
    echo "Disallow: {$path}\n";
}
echo 'Sitemap: ' . edigit_url('sitemap.xml') . "\n";
