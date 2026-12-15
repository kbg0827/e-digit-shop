<?php
// Local-only preview. Apache production uses .htaccess, not this router.
declare(strict_types=1);
if (PHP_SAPI !== 'cli-server') { http_response_code(404); exit; }
$root = dirname(__DIR__);
if (!getenv('EDIGIT_ENV_FILE')) {
    putenv('EDIGIT_ENV_FILE=' . $root . '/tests/env.testing');
}
$path = rawurldecode((string) (parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH) ?: '/'));
if (preg_match('#(?:^|/)(?:\.|php-api|includes|scripts|tests|var|releases)(?:/|$)|\.env|\.(?:sql|md|log|zip|bak|ini|patch)$|/edigit-diagnostic\.php$#i', $path) || str_contains($path, '..')) {
    http_response_code(403); exit('Accès refusé.');
}
$cleanPages = ['contact', 'a-propos', 'formations', 'consultations', 'consultation', 'livres-ebooks', 'annonces', 'livraison-retours', 'mentions-legales', 'confidentialite', 'conditions-vente', 'conditions-utilisation', 'cookies'];
if (strtolower($_SERVER['HTTP_HOST'] ?? '') === 'drberthe.e-digitshop.com') {
    if (preg_match('#^/(css|fonts|img)/[a-z0-9_./-]+\.(css|woff2?|ttf|eot|svg|png|jpe?g|webp|gif|ico)$#iD', $path) && is_file($root . $path)) {
        return false;
    }
    require $root . '/distributeur.php';
    return true;
}
$redirect = null;
if ($path === '/index.php') $redirect = '/';
if ($path === '/shop.php') $redirect = '/boutique';
if ($path === '/robots.php') $redirect = '/robots.txt';
if ($path === '/sitemap.php') $redirect = '/sitemap.xml';
foreach ($cleanPages as $cleanPage) {
    if ($path === '/' . $cleanPage . '.php') $redirect = '/' . $cleanPage;
}
if ($redirect === null && preg_match('#^/(?:produit|categorie)/[a-z0-9-]+/$#', $path)) $redirect = rtrim($path, '/');
if ($redirect === null && preg_match('#^/(?:boutique|contact|a-propos|formations|consultations|consultation|livres-ebooks|annonces|livraison-retours|mentions-legales|confidentialite|conditions-vente|conditions-utilisation|cookies)/$#', $path)) $redirect = rtrim($path, '/');
if ($redirect !== null) {
    $query = parse_url($_SERVER['REQUEST_URI'], PHP_URL_QUERY);
    header('Location: ' . $redirect . ($query ? '?' . $query : ''), true, 301);
    return true;
}
if (str_starts_with($path, '/api/')) {
    $_SERVER['SCRIPT_NAME'] = '/php-api/index.php';
    require $root . '/php-api/index.php';
    return true;
}
$aliases = ['boutique' => 'shop.php', 'contact' => 'contact.php', 'a-propos' => 'a-propos.php', 'formations' => 'formations.php', 'consultations' => 'consultations.php', 'consultation' => 'consultation.php', 'livres-ebooks' => 'livres-ebooks.php', 'annonces' => 'annonces.php', 'livraison-retours' => 'livraison-retours.php', 'mentions-legales' => 'mentions-legales.php', 'confidentialite' => 'confidentialite.php', 'conditions-vente' => 'conditions-vente.php', 'conditions-utilisation' => 'conditions-utilisation.php', 'cookies' => 'cookies.php', 'robots.txt' => 'robots.php', 'sitemap.xml' => 'sitemap.php'];
$file = $path === '/' ? 'index.php' : ($aliases[trim($path, '/')] ?? ltrim($path, '/'));
if (preg_match('#^/produit/([a-z0-9-]+)/?$#', $path, $matches)) {
    $_GET['product'] = $matches[1];
    $file = 'product-details.php';
}
if (preg_match('#^/categorie/([a-z0-9-]+)/?$#', $path)) {
    $file = 'categorie.php';
}
if (is_file($root . '/' . $file) && pathinfo($file, PATHINFO_EXTENSION) !== 'php') return false;
if (!is_file($root . '/' . $file)) $file = '404.php';
$_SERVER['SCRIPT_NAME'] = '/' . $file;
require $root . '/' . $file;
return true;
