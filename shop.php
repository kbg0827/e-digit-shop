<?php
require_once __DIR__ . '/includes/seo.php';
require_once __DIR__ . '/php-api/catalog.php';

function edigit_shop_h(string $value): string
{
    return htmlspecialchars($value, ENT_QUOTES, 'UTF-8');
}

function edigit_shop_price(array $product): string
{
    $price = $product['prices']['rdc'] ?? $product['price'] ?? null;
    if (is_numeric($price)) {
        return number_format((float) $price, fmod((float) $price, 1) === 0.0 ? 0 : 2, ',', ' ') . ' USD';
    }

    return trim((string) ($product['priceLabel'] ?? 'Prix sur demande')) ?: 'Prix sur demande';
}

try {
    $catalog = catalog_payload(db());
} catch (Throwable $exception) {
    error_log('[shop-page] ' . $exception->getMessage());
    $catalog = load_seed_catalog();
    $catalog['products'] = array_map(
        static fn(array $product, int $index): array => normalize_product($product, $index * 10),
        $catalog['products'],
        array_keys($catalog['products'])
    );
}

$catalogProducts = array_values(array_filter($catalog['products'], static fn(array $product): bool => !empty($product['active'])));
$publishedCategoryIds = [];
foreach ($catalogProducts as $catalogProduct) {
    $publishedCategoryIds[(string) ($catalogProduct['category'] ?? '')] = true;
}
$catalogCategories = array_values(array_filter($catalog['categories'], static fn(array $category): bool =>
    isset($publishedCategoryIds[(string) ($category['id'] ?? '')])
    && preg_match('/^[a-z0-9-]{1,120}$/D', (string) ($category['id'] ?? '')) === 1
));
$requestedCategorySlug = $edigitRequestedCategorySlug ?? null;
$selectedCategory = null;
if ($requestedCategorySlug !== null) {
    foreach ($catalogCategories as $catalogCategory) {
        if ((string) $catalogCategory['id'] === $requestedCategorySlug) {
            $selectedCategory = $catalogCategory;
            break;
        }
    }
    if ($selectedCategory === null) {
        require __DIR__ . '/404.php';
        return;
    }
}
$isCategoryPage = $selectedCategory !== null;
$categoryLabel = $isCategoryPage ? trim((string) $selectedCategory['label']) : '';
$catalogPath = $isCategoryPage ? 'categorie/' . rawurlencode($requestedCategorySlug) : 'boutique';
$catalogTitle = $isCategoryPage
    ? $categoryLabel . ' à Kinshasa | E-Digit Shop'
    : 'Boutique en ligne RDC | Produits bien-être E-Digit Shop';
$catalogDescription = $isCategoryPage
    ? 'Découvrez les produits de la catégorie ' . $categoryLabel . ' chez E-Digit Shop à Kinshasa. Consultez les prix et les fiches avant de commander en RDC.'
    : 'Achetez en ligne en RDC des produits bien-être, packs, formations et eBooks avec E-Digit Shop : prix, BV, stock et commande WhatsApp.';
$displayProducts = $isCategoryPage
    ? array_values(array_filter($catalogProducts, static fn(array $product): bool => (string) ($product['category'] ?? '') === $requestedCategorySlug))
    : $catalogProducts;
$catalogBreadcrumb = $isCategoryPage
    ? ['Accueil' => '/', 'Boutique' => 'boutique', $categoryLabel => $catalogPath]
    : ['Accueil' => '/', 'Boutique' => 'boutique'];
?>
<!DOCTYPE html>
<html lang="fr">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta http-equiv="X-UA-Compatible" content="ie=edge">
    <?php edigit_render_seo([
        'title' => $catalogTitle,
        'description' => $catalogDescription,
        'keywords' => $isCategoryPage ? $categoryLabel . ', boutique en ligne RDC, E-Digit Shop, Kinshasa' : 'boutique en ligne RDC, produits bien-être RDC, achat en ligne RDC, livraison Kinshasa, Bzzworld Kinshasa, E-Digit Shop',
        'path' => $catalogPath,
        'robots' => $_GET === [] || ($isCategoryPage && count($_GET) === 1 && isset($_GET['slug'])) ? 'index,follow' : 'noindex,follow',
        'structuredData' => [
            edigit_breadcrumb_schema($catalogBreadcrumb),
            [
                '@context' => 'https://schema.org',
                '@type' => 'CollectionPage',
                'name' => $isCategoryPage ? $categoryLabel . ' | E-Digit Shop' : 'Boutique en ligne E-Digit Shop',
                'url' => edigit_url($catalogPath),
                'description' => $catalogDescription,
                'isPartOf' => [
                    '@id' => edigit_url('/') . '#website',
                ],
            ],
        ],
    ]); ?>

    <link rel="stylesheet" href="css/fonts-local.css?v=20260928-security1">
    <link rel="stylesheet" href="css/bootstrap-4.6.2.min.css" type="text/css">
    <link rel="stylesheet" href="css/font-awesome.min.css" type="text/css">
    <link rel="stylesheet" href="css/elegant-icons.css" type="text/css">
    <link rel="stylesheet" href="css/jquery-ui-1.14.2.min.css" type="text/css">
    <link rel="stylesheet" href="css/magnific-popup-1.2.0.css" type="text/css">
    <link rel="stylesheet" href="css/owl.carousel.min.css" type="text/css">
    <link rel="stylesheet" href="css/slicknav.min.css" type="text/css">
    <link rel="stylesheet" href="css/style.css?v=20261106-promotions1" type="text/css">
    <link rel="stylesheet" href="css/site-motion.css?v=20260924-motion1" type="text/css">
</head>

<body>
    <div id="preloder"><div class="loader"></div></div>

    <div class="offcanvas-menu-overlay"></div>
    <div class="offcanvas-menu-wrapper">
        <div class="offcanvas__close">+</div>
        <ul class="offcanvas__widget"></ul>
        <div class="offcanvas__logo"><a href="./index.php"><img src="img/logo.png" alt="E-Digit Shop"></a></div>
        <div id="mobile-menu-wrap"></div>
        <div class="offcanvas__auth"></div>
    </div>

    <header class="header">
        <div class="container-fluid">
            <div class="row">
                <div class="col-xl-3 col-lg-2"><div class="header__logo"><a href="./index.php"><img src="img/logo.png" alt="E-Digit Shop"></a></div></div>
                <div class="col-xl-6 col-lg-7"><nav class="header__menu"><ul><li><a href="./index.php">Accueil</a></li><li class="active"><a href="./shop.php">Boutique</a></li><li><a href="./consultation.php">Formation &amp; Consultation</a></li><li><a href="./a-propos.php">À propos</a></li><li><a href="./contact.php">Contact</a></li></ul></nav></div>
                <div class="col-lg-3"><div class="header__right"><div class="header__right__auth"></div><ul class="header__right__widget"></ul></div></div>
            </div>
            <div class="canvas__open"><i class="fa fa-bars"></i></div>
        </div>
    </header>

    <div class="breadcrumb-option">
        <div class="container"><div class="row"><div class="col-lg-12"><div class="breadcrumb__links"><a href="<?= edigit_shop_h(edigit_url('/')) ?>"><i class="fa fa-home"></i> Accueil</a><?php if ($isCategoryPage): ?><a href="<?= edigit_shop_h(edigit_url('boutique')) ?>">Boutique</a><span><?= edigit_shop_h($categoryLabel) ?></span><?php else: ?><span>Boutique</span><?php endif; ?></div></div></div></div>
    </div>

    <section class="shop spad" <?= $isCategoryPage ? 'data-server-category' : '' ?>>
        <div class="container">
            <div class="row">
                <div class="col-lg-3 col-md-3">
                    <aside class="shop__sidebar" aria-label="Filtres du catalogue">
                        <div class="sidebar__categories bzz-sidebar-panel">
                            <div class="section-title"><h2>Catégories</h2></div>
                            <ul>
                                <li><a href="<?= edigit_shop_h(edigit_url('boutique')) ?>" <?= !$isCategoryPage ? 'aria-current="page"' : '' ?>>Tous les produits</a></li>
                                <?php foreach ($catalogCategories as $catalogCategory): ?>
                                <?php $sidebarCategoryId = (string) $catalogCategory['id']; ?>
                                <li><a href="<?= edigit_shop_h(edigit_url('categorie/' . rawurlencode($sidebarCategoryId))) ?>" <?= $sidebarCategoryId === $requestedCategorySlug ? 'aria-current="page"' : '' ?>><?= edigit_shop_h((string) $catalogCategory['label']) ?></a></li>
                                <?php endforeach; ?>
                            </ul>
                        </div>
                    </aside>
                </div>
                <div class="col-lg-9 col-md-9">
                    <div class="row">
                        <div class="col-lg-12">
                            <div class="bzz-shop-head">
                                <span class="bzz-kicker"><?= $isCategoryPage ? 'Catégorie E-Digit Shop' : 'Catalogue E-Digit Shop' ?></span>
                                <h1><?= edigit_shop_h($isCategoryPage ? $categoryLabel . ' à Kinshasa' : 'Boutique en ligne E-Digit Shop en RDC') ?></h1>
                                <p><?= edigit_shop_h($catalogDescription) ?></p>
                            </div>
                        </div>
                        <div id="bzz-shop-products" class="bzz-shop-grid row col-lg-12">
                            <?php foreach ($displayProducts as $catalogProduct): ?>
                            <?php
                                $productName = (string) ($catalogProduct['name'] ?? 'Produit');
                                $productSlug = edigit_product_slug($catalogProduct);
                                $productUrl = edigit_url('produit/' . rawurlencode($productSlug));
                                $image = catalog_public_url((string) ($catalogProduct['image'] ?? ''), true);
                                $imageUrl = $image === '' ? edigit_url('img/logo.png') : (str_starts_with($image, 'https://') ? $image : edigit_url($image));
                                $short = trim((string) ($catalogProduct['short'] ?? ''));
                            ?>
                            <div class="col-lg-4 col-md-6">
                                <article class="product__item bzz-product-card">
                                    <a class="product__item__pic bzz-product-media" href="<?= edigit_shop_h($productUrl) ?>" aria-label="Voir <?= edigit_shop_h($productName) ?>">
                                        <span class="bzz-card-placeholder"><img src="<?= edigit_shop_h($imageUrl) ?>" alt="<?= edigit_shop_h($productName) ?>" loading="lazy" decoding="async"></span>
                                        <span class="bzz-product-quick">Voir le détail</span>
                                    </a>
                                    <div class="product__item__text">
                                        <h6><a href="<?= edigit_shop_h($productUrl) ?>"><?= edigit_shop_h($productName) ?></a></h6>
                                        <?php if ($short !== ''): ?><p class="bzz-product-short"><?= edigit_shop_h($short) ?></p><?php endif; ?>
                                        <div class="bzz-product-bottom">
                                            <div class="product__price" data-server-price="<?= edigit_shop_h((string) $catalogProduct['id']) ?>"><?= edigit_shop_h(edigit_shop_price($catalogProduct)) ?></div>
                                            <div class="bzz-card-actions-mini"><button type="button" class="bzz-card-cart" data-add-to-cart="<?= edigit_shop_h((string) $catalogProduct['id']) ?>" aria-label="Ajouter <?= edigit_shop_h($productName) ?> au panier"><span class="icon_bag_alt"></span></button></div>
                                        </div>
                                        <a class="bzz-product-action bzz-product-action--detail" href="<?= edigit_shop_h($productUrl) ?>">Voir la fiche</a>
                                    </div>
                                </article>
                            </div>
                            <?php endforeach; ?>
                            <?php if ($displayProducts === []): ?><div class="col-lg-12"><div class="bzz-empty">Aucun produit disponible pour le moment.</div></div><?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <footer class="footer"></footer>

    <div class="search-model"><div class="h-100 d-flex align-items-center justify-content-center"><div class="search-close-switch">+</div><form class="search-model-form"><input type="text" id="search-input" placeholder="Rechercher un produit..."></form></div></div>

    <script src="js/jquery-3.7.1.min.js"></script>
    <script src="js/bootstrap-4.6.2.bundle.min.js"></script>
    <script src="js/jquery.magnific-popup-1.2.0.min.js"></script>
    <script src="js/jquery-ui-1.14.2.min.js"></script>
    <script src="js/mixitup.min.js"></script>
    <script src="js/jquery.countdown.min.js"></script>
    <script src="js/jquery.slicknav.js"></script>
    <script src="js/owl.carousel.min.js"></script>
    <script src="js/jquery.nicescroll.min.js"></script>
    <script src="js/bzzworld-products.js?v=20261106-promotions1"></script>
    <script src="js/edigit-api.js?v=20260928-security1"></script>
    <script src="js/bzzworld-store.js?v=20261106-promotions1"></script>
    <script src="js/main.js?v=20260928-security1"></script>
    <script src="js/site-motion.js?v=20260928-security1" defer></script>
</body>

</html>
