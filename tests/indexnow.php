<?php

declare(strict_types=1);

putenv('EDIGIT_ENV_FILE=' . __DIR__ . '/env.testing');
require_once __DIR__ . '/../php-api/indexnow.php';

function check_indexnow(bool $condition, string $label): void
{
    if (!$condition) {
        throw new RuntimeException('IndexNow : ' . $label);
    }
}

$keyFile = __DIR__ . '/../' . INDEXNOW_KEY . '.txt';
check_indexnow(is_file($keyFile), 'fichier de clé absent');
check_indexnow(trim((string) file_get_contents($keyFile)) === INDEXNOW_KEY, 'contenu de clé incorrect');
check_indexnow(indexnow_key_url() === INDEXNOW_SITE . '/' . INDEXNOW_KEY . '.txt', 'URL de clé');

$public = indexnow_public_urls([
    INDEXNOW_SITE . '/', INDEXNOW_SITE . '/produit/alpha-meta', INDEXNOW_SITE . '/produit/alpha-meta',
    'http://e-digitshop.onlinewebshop.net/', INDEXNOW_SITE . '/boutique?search=alpha',
    'https://other.example/produit/alpha-meta', INDEXNOW_SITE . '/admin.php',
    INDEXNOW_SITE . ':8443/produit/alpha-meta', INDEXNOW_SITE . '/categorie/nutrition/',
    'https://user@e-digitshop.onlinewebshop.net/produit/alpha-meta',
]);
check_indexnow($public === [INDEXNOW_SITE . '/', INDEXNOW_SITE . '/produit/alpha-meta'], 'filtre des URL canoniques');

$before = ['products' => [], 'categories' => [['id' => 'nutrition', 'label' => 'Nutrition']]];
$newProduct = ['id' => 'new-widget', 'name' => 'New Widget', 'category' => 'nutrition', 'active' => true];
$after = ['products' => [$newProduct], 'categories' => $before['categories']];
$created = indexnow_catalog_change_urls($before, $after);
check_indexnow($created === [
    INDEXNOW_SITE . '/produit/new-widget', INDEXNOW_SITE . '/categorie/nutrition',
    INDEXNOW_SITE . '/', INDEXNOW_SITE . '/boutique',
], 'création produit et catégorie');
check_indexnow(indexnow_catalog_change_urls($after, $after) === [], 'catalogue inchangé');

$inactiveProduct = array_replace($newProduct, ['active' => false]);
$inactive = ['products' => [$inactiveProduct], 'categories' => $before['categories']];
check_indexnow(indexnow_catalog_change_urls($before, $inactive) === [], 'création inactive non publiée');
check_indexnow(indexnow_catalog_change_urls($inactive, [
    'products' => [array_replace($inactiveProduct, ['name' => 'Renommé'])],
    'categories' => [['id' => 'nutrition', 'label' => 'Nutrition renommée']],
]) === [], 'modification inactive non publiée');
$activated = indexnow_catalog_change_urls($inactive, $after);
check_indexnow($activated === $created, 'activation du produit');
$deactivated = indexnow_catalog_change_urls($after, $inactive);
check_indexnow(in_array(INDEXNOW_SITE . '/produit/new-widget', $deactivated, true), 'URL désactivée signalée');
check_indexnow(in_array(INDEXNOW_SITE . '/categorie/nutrition', $deactivated, true), 'catégorie vidée signalée');
check_indexnow(!in_array(INDEXNOW_SITE . '/produit/new-widget', indexnow_catalog_change_urls($inactive, $inactive), true), 'aucune URL inactive stable');

$movedProduct = array_replace($newProduct, ['category' => 'beauty']);
$moved = ['products' => [$movedProduct], 'categories' => [
    ['id' => 'nutrition', 'label' => 'Nutrition'], ['id' => 'beauty', 'label' => 'Beauté'],
]];
$movedUrls = indexnow_catalog_change_urls($after, $moved);
check_indexnow(in_array(INDEXNOW_SITE . '/categorie/nutrition', $movedUrls, true), 'ancienne catégorie');
check_indexnow(in_array(INDEXNOW_SITE . '/categorie/beauty', $movedUrls, true), 'nouvelle catégorie');
check_indexnow(in_array(INDEXNOW_SITE . '/produit/new-widget', $movedUrls, true), 'produit déplacé');

$deleted = indexnow_catalog_change_urls($after, $before);
check_indexnow(in_array(INDEXNOW_SITE . '/produit/new-widget', $deleted, true), 'URL supprimée');
$relabeled = ['products' => [$newProduct], 'categories' => [['id' => 'nutrition', 'label' => 'Nouvelle nutrition']]];
$relabeledUrls = indexnow_catalog_change_urls($after, $relabeled);
check_indexnow(in_array(INDEXNOW_SITE . '/produit/new-widget', $relabeledUrls, true), 'produit avec catégorie renommée');
check_indexnow(in_array(INDEXNOW_SITE . '/categorie/nutrition', $relabeledUrls, true), 'catégorie renommée');

$withInactive = ['products' => [$newProduct, array_replace($inactiveProduct, ['id' => 'hidden-widget'])], 'categories' => $before['categories']];
$renamedWithInactive = ['products' => $withInactive['products'], 'categories' => [['id' => 'nutrition', 'label' => 'Nouveau nom']]];
$renamedUrls = indexnow_catalog_change_urls($withInactive, $renamedWithInactive);
check_indexnow(!in_array(INDEXNOW_SITE . '/produit/hidden-widget', $renamedUrls, true), 'catégorie renommée sans produit inactif');

$xml = '<?xml version="1.0"?><urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">'
    . '<url><loc>' . INDEXNOW_SITE . '/</loc></url>'
    . '<url><loc>' . INDEXNOW_SITE . '/produit/alpha-meta</loc></url></urlset>';
check_indexnow(indexnow_sitemap_urls($xml) === [INDEXNOW_SITE . '/', INDEXNOW_SITE . '/produit/alpha-meta'], 'lecture du sitemap');
try {
    indexnow_sitemap_urls(str_replace('/produit/alpha-meta', '/admin.php', $xml));
    throw new RuntimeException('Sitemap technique accepté.');
} catch (RuntimeException $exception) {
    check_indexnow($exception->getMessage() !== 'Sitemap technique accepté.', 'rejet des URL techniques');
}

$transportCalled = false;
$status = indexnow_submit($created, static function (string $endpoint, ?string $body) use (&$transportCalled): array {
    $transportCalled = true;
    check_indexnow($endpoint === INDEXNOW_ENDPOINT, 'point de soumission');
    $payload = json_decode((string) $body, true, 512, JSON_THROW_ON_ERROR);
    check_indexnow($payload['host'] === 'e-digitshop.onlinewebshop.net', 'hôte de la soumission');
    check_indexnow($payload['keyLocation'] === indexnow_key_url(), 'emplacement de clé');
    check_indexnow(count($payload['urlList']) === 4, 'nombre d’URL envoyées');

    return ['status' => 202, 'body' => ''];
});
check_indexnow($transportCalled && $status === 202, 'transport simulé');

fwrite(STDOUT, "IndexNow OK : clé, URL publiques, mutations du catalogue, sitemap et transport simulé.\n");
