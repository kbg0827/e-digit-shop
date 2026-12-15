<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/security.php';

const DISTRIBUTOR_HOST = 'drberthe.e-digitshop.com';
const DISTRIBUTOR_TITLE = 'Dr Berthe | Distribution Bzzworld à Lubumbashi';
const DISTRIBUTOR_CONTACT = 'https://wa.me/243811591257';
const DISTRIBUTOR_DELIVERY = 'Dr Berthe vous confirme les frais et le délai de livraison sur WhatsApp avant de valider votre commande.';

function distributor_error(int $status, string $message): never
{
    http_response_code($status);
    header('Cache-Control: no-store');
    header('X-Robots-Tag: noindex');
    exit($message);
}

function distributor_h(string $value): string
{
    return htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function distributor_money(int $cents): string
{
    return number_format($cents / 100, $cents % 100 === 0 ? 0 : 2, ',', ' ') . ' USD';
}

if (!in_array(strtolower($_SERVER['HTTP_HOST'] ?? ''), [DISTRIBUTOR_HOST, DISTRIBUTOR_HOST . ':443'], true)) {
    distributor_error(404, 'Boutique introuvable.');
}
$path = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH);
$base = 'https://' . DISTRIBUTOR_HOST;
$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
if (!in_array($method, ['GET', 'HEAD'], true) && !($method === 'POST' && $path === '/commandes')) {
    header('Allow: ' . ($path === '/commandes' ? 'GET, HEAD, POST' : 'GET, HEAD'));
    distributor_error(405, 'Méthode indisponible.');
}
if ($path === '/robots.txt') {
    header('Content-Type: text/plain; charset=utf-8');
    exit("User-agent: *\nAllow: /\nSitemap: $base/sitemap.xml\n");
}
if ($path === '/sitemap.xml') {
    header('Content-Type: application/xml; charset=utf-8');
    exit('<?xml version="1.0" encoding="UTF-8"?><urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9"><url><loc>' . $base . '/</loc></url></urlset>');
}
$detail = preg_match('#^/produit/([a-z0-9-]+)$#D', (string) $path, $matches) === 1;
if (!$detail && !in_array($path, ['/', '/boutique', '/commandes'], true)) {
    distributor_error(404, 'Page introuvable.');
}

$products = [];
$product = null;
$lines = [];
$total = 0;
if ($path !== '/') {
    require_once __DIR__ . '/php-api/catalog.php';
    require_once __DIR__ . '/includes/product-slug.php';
    try {
        $items = catalog_products(db());
    } catch (Throwable $error) {
        if (PHP_SAPI !== 'cli-server' || app_config()['is_prod']) {
            distributor_error(503, 'Le catalogue est temporairement indisponible.');
        }
        $items = array_map('normalize_product', load_seed_catalog()['products']);
    }
    foreach ($items as $item) {
        if (empty($item['active'])) {
            continue;
        }
        $price = $item['prices']['rdc'] ?? $item['price'] ?? null;
        $item['cents'] = is_numeric($price) && $price >= 0 ? (int) round((float) $price * 100) : null;
        $item['limit'] = min(99, max(0, (int) ($item['quantity'] ?? 99)));
        $item['slug'] = edigit_product_slug($item);
        $products[$item['id']] = $item;
        if ($detail && $matches[1] === $item['slug']) {
            $product = $item;
        }
    }
    if ($detail && $product === null) {
        distributor_error(404, 'Produit introuvable.');
    }
}

if ($detail || $path === '/commandes') {
    session_name('EDIGIT_DISTRIBUTOR_CART');
    session_set_cookie_params(['path' => '/', 'domain' => '', 'httponly' => true, 'secure' => PHP_SAPI !== 'cli-server', 'samesite' => 'Lax']);
    if (!session_start(['use_strict_mode' => 1, 'use_only_cookies' => 1])) {
        distributor_error(503, 'Panier temporairement indisponible.');
    }
    header('Cache-Control: private, no-store');
    $_SESSION['csrf'] ??= bin2hex(random_bytes(32));
    $_SESSION['items'] ??= [];
}
if ($method === 'POST') {
    if (!is_string($_POST['csrf'] ?? null) || !hash_equals($_SESSION['csrf'], $_POST['csrf'])) {
        distributor_error(403, 'Rechargez la page avant de modifier votre panier.');
    }
    $id = $_POST['id'] ?? null;
    $action = $_POST['action'] ?? null;
    if (!is_string($id) || !in_array($action, ['add', 'set', 'remove'], true)) {
        distributor_error(400, 'Modification du panier invalide.');
    }
    if ($action === 'remove') {
        unset($_SESSION['items'][$id]);
    } else {
        $quantity = filter_input(INPUT_POST, 'quantity', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => 99]]);
        if (!$quantity || !isset($products[$id]['cents'])) {
            distributor_error(422, 'Produit ou quantité indisponible. Revenez au panier.');
        }
        $quantity += $action === 'add' ? ($_SESSION['items'][$id] ?? 0) : 0;
        if ($quantity > $products[$id]['limit']) {
            distributor_error(422, 'La quantité demandée dépasse le stock disponible. Revenez au panier.');
        }
        $_SESSION['items'][$id] = $quantity;
    }
    header('Location: /commandes', true, 303);
    exit;
}
$blocked = false;
$message = ['Bonjour Dr Berthe, je souhaite commander à Lubumbashi.'];
if ($path === '/commandes') {
    foreach ($_SESSION['items'] as $id => $quantity) {
        $item = $products[$id] ?? null;
        $available = isset($item['cents']) && $quantity <= $item['limit'];
        $amount = $available ? $item['cents'] * $quantity : null;
        $name = $item['name'] ?? 'Produit retiré du catalogue';
        $lines[] = compact('id', 'quantity', 'name', 'amount');
        if (!$available) {
            $blocked = true;
            continue;
        }
        $total += $amount;
        $message[] = $quantity . ' × ' . $name . ' : ' . distributor_money($amount);
    }
    $message[] = 'Total hors livraison : ' . distributor_money($total);
    $message[] = 'Merci de me confirmer les frais et le délai de livraison.';
}
$title = match ($path) {
    '/' => DISTRIBUTOR_TITLE,
    '/boutique' => 'Boutique | Dr Berthe',
    '/commandes' => 'Commandes | Dr Berthe',
    default => $product['name'] . ' | Dr Berthe',
};
$canonical = ($detail || $path === '/boutique' ? 'https://e-digitshop.com' : $base) . $path;
?>
<!doctype html>
<html lang="fr"><head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= distributor_h($title) ?></title>
<meta name="description" content="Retrouvez les produits Bzzworld de Dr Berthe et les tarifs RDC. Commandez par WhatsApp pour une livraison dans toutes les communes de Lubumbashi.">
<?php if ($path === '/commandes'): ?><meta name="robots" content="noindex,follow"><?php endif; ?>
<link rel="canonical" href="<?= distributor_h($canonical) ?>">
<link rel="stylesheet" href="/css/bootstrap-4.6.2.min.css">
<link rel="icon" href="/img/icons/favicon-32.png">
</head><body>
<header class="border-bottom"><div class="container py-3 d-flex flex-wrap align-items-center justify-content-between">
<a href="/"><img src="/img/brand/e-digit-logo-wide.png" width="120" alt="E-Digit Shop"></a>
<nav class="nav" aria-label="Navigation principale"><a class="nav-link" href="/">Accueil</a><a class="nav-link" href="/boutique">Boutique</a><a class="nav-link" href="/commandes">Commandes</a></nav>
</div></header>
<main class="container py-4">
<?php if ($path === '/'): ?>
<div class="row align-items-center"><div class="col-md-7 py-4"><h1><?= DISTRIBUTOR_TITLE ?></h1>
<p class="lead">Faites livrer vos produits Bzzworld dans toutes les communes de Lubumbashi, en RDC.</p>
<p><?= DISTRIBUTOR_DELIVERY ?></p>
<a class="btn btn-dark" href="/boutique">Voir la boutique</a></div>
<div class="col-md-5"><img class="img-fluid" src="/img/brand/e-digit-brand-hero.png" alt="E-Digit Shop"></div></div>
<?php elseif ($path === '/boutique'): ?>
<h1>Boutique de Dr Berthe</h1><p>Catalogue E-Digit Shop · Tarifs RDC</p>
<?php if (!$products): ?><p>Le catalogue est vide pour le moment.</p><?php endif; ?>
<div class="row"><?php foreach ($products as $item): ?>
<article class="col-6 col-md-4 col-lg-3 mb-4">
<a href="/produit/<?= distributor_h($item['slug']) ?>">
<img class="img-fluid" loading="lazy" src="<?= distributor_h(str_starts_with($item['image'], 'img/') ? '/' . $item['image'] : ($item['image'] ?: '/img/logo.png')) ?>" alt="">
<h2 class="h5 mt-2"><?= distributor_h($item['name']) ?></h2></a>
<p><?= $item['cents'] === null ? 'Prix sur demande' : distributor_money($item['cents']) ?></p></article>
<?php endforeach; ?></div>
<?php elseif ($detail): ?>
<p><a href="/boutique">Retour à la boutique</a></p><div class="row"><div class="col-md-5">
<img class="img-fluid" src="<?= distributor_h(str_starts_with($product['image'], 'img/') ? '/' . $product['image'] : ($product['image'] ?: '/img/logo.png')) ?>" alt="<?= distributor_h($product['name']) ?>"></div>
<article class="col-md-7"><h1><?= distributor_h($product['name']) ?></h1><p>Dr Berthe · Lubumbashi</p>
<p><?= distributor_h($product['short']) ?></p><p><?= nl2br(distributor_h($product['description'])) ?></p>
<?php if ($product['highlights']): ?><ul><?php foreach ($product['highlights'] as $highlight): ?><li><?= distributor_h($highlight) ?></li><?php endforeach; ?></ul><?php endif; ?>
<p><?= $product['cents'] === null ? 'Prix sur demande' : 'Tarif RDC · ' . distributor_money($product['cents']) ?></p>
<?php if ($product['limit'] === 0): ?><p>Rupture de stock</p>
<?php elseif ($product['cents'] !== null): ?>
<form action="/commandes" method="post"><input type="hidden" name="csrf" value="<?= $_SESSION['csrf'] ?>"><input type="hidden" name="id" value="<?= distributor_h($product['id']) ?>"><input type="hidden" name="action" value="add">
<label>Quantité <input type="number" name="quantity" value="1" min="1" max="<?= $product['limit'] ?>" required></label>
<button class="btn btn-dark">Ajouter au panier</button></form>
<?php else: ?><a href="<?= DISTRIBUTOR_CONTACT ?>">Demander le prix à Dr Berthe</a><?php endif; ?></article></div>
<?php else: ?>
<h1>Commandes</h1><p>Votre panier chez Dr Berthe à Lubumbashi.</p>
<?php if (!$lines): ?><p>Votre panier est vide.</p><a href="/boutique">Parcourir la boutique</a>
<?php else: foreach ($lines as $line): ?>
<form class="border-bottom py-3" action="/commandes" method="post">
<h2 class="h5"><?= distributor_h($line['name']) ?></h2>
<p><?= $line['amount'] === null ? 'Produit ou quantité indisponible' : distributor_money($line['amount']) ?></p>
<input type="hidden" name="csrf" value="<?= $_SESSION['csrf'] ?>"><input type="hidden" name="id" value="<?= distributor_h((string) $line['id']) ?>">
<label>Quantité <input type="number" name="quantity" min="1" max="99" value="<?= $line['quantity'] ?>" required></label>
<button class="btn btn-outline-dark" name="action" value="set">Modifier</button>
<button class="btn btn-link" name="action" value="remove" formnovalidate>Retirer</button></form>
<?php endforeach; if ($blocked): ?><p>Modifiez ou retirez les articles indisponibles pour continuer.</p>
<?php else: ?><p class="h5 mt-3">Total hors livraison · <?= distributor_money($total) ?></p>
<p><?= DISTRIBUTOR_DELIVERY ?></p>
<a class="btn btn-success" href="<?= DISTRIBUTOR_CONTACT ?>?text=<?= rawurlencode(implode("\n", $message)) ?>">Ouvrir le panier dans WhatsApp</a>
<p class="mt-2">Appuyez ensuite sur « Envoyer » dans WhatsApp.</p>
<?php endif; endif; endif; ?>
</main><footer class="container border-top py-3">WhatsApp Business de Dr Berthe · <a href="<?= DISTRIBUTOR_CONTACT ?>">+243 811 591 257</a></footer>
</body></html>
