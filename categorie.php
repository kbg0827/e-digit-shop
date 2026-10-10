<?php

declare(strict_types=1);

$requestPath = (string) (parse_url($_SERVER['REQUEST_URI'] ?? '', PHP_URL_PATH) ?: '');
if (!preg_match('#/categorie/([a-z0-9-]{1,120})/?$#iD', $requestPath, $matches)) {
    require __DIR__ . '/404.php';
    return;
}

$edigitRequestedCategorySlug = strtolower($matches[1]);
require __DIR__ . '/shop.php';
