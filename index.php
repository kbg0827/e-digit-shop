<?php
require_once __DIR__ . '/includes/seo.php';
require_once __DIR__ . '/includes/agent-readiness.php';

if (in_array($_SERVER['REQUEST_METHOD'] ?? 'GET', ['GET', 'HEAD'], true)) {
    header('Link: ' . \App\Support\AgentReadiness::LINK, false);
    header('Vary: Accept', false);
    if (\App\Support\AgentReadiness::wantsMarkdown($_SERVER['HTTP_ACCEPT'] ?? null)) {
        header('Content-Type: text/markdown; charset=utf-8');
        header('Cache-Control: no-store');
        echo \App\Support\AgentReadiness::markdown(edigit_url('/'));
        exit;
    }
}
require_once __DIR__ . '/php-api/catalog.php';

function edigit_home_h(string $value): string
{
    return htmlspecialchars($value, ENT_QUOTES, 'UTF-8');
}

function edigit_home_product_url(array $product): string
{
    return edigit_url('produit/' . rawurlencode(edigit_product_slug($product)));
}

function edigit_home_image_url(array $product): string
{
    $image = catalog_public_url((string) ($product['image'] ?? ''), true);
    if ($image === '') {
        return edigit_url('img/logo.png');
    }

    return str_starts_with($image, 'https://') ? $image : edigit_url($image);
}

function edigit_home_price(array $product): string
{
    $price = $product['prices']['rdc'] ?? $product['price'] ?? null;
    if (is_numeric($price)) {
        return number_format((float) $price, fmod((float) $price, 1) === 0.0 ? 0 : 2, ',', ' ') . ' USD';
    }

    return trim((string) ($product['priceLabel'] ?? 'Prix sur demande')) ?: 'Prix sur demande';
}

try {
    $homeCatalog = catalog_payload(db());
} catch (Throwable $exception) {
    error_log('[home-page] ' . $exception->getMessage());
    $homeCatalog = load_seed_catalog();
}

$homeProducts = array_values(array_filter(
    $homeCatalog['products'],
    static fn(array $product): bool => truthy($product['active'] ?? null, true)
));
$homePublishedCategoryIds = [];
foreach ($homeProducts as $homeProduct) {
    $homePublishedCategoryIds[(string) ($homeProduct['category'] ?? '')] = true;
}
$homeCategories = array_values(array_filter(
    $homeCatalog['categories'],
    static fn(array $category): bool => isset($homePublishedCategoryIds[(string) ($category['id'] ?? '')])
        && preg_match('/^[a-z0-9-]{1,120}$/D', (string) ($category['id'] ?? '')) === 1
));
$homeCategoryLabels = [];
foreach ($homeCategories as $homeCategory) {
    $homeCategoryLabels[(string) $homeCategory['id']] = (string) $homeCategory['label'];
}

$homeHeroProduct = null;
foreach ($homeProducts as $homeProduct) {
    if (($homeProduct['id'] ?? '') === 'angel-moon') {
        $homeHeroProduct = $homeProduct;
        break;
    }
}
$homeHeroProduct ??= $homeProducts[0] ?? null;
$homeHeroName = $homeHeroProduct === null ? 'E-Digit Shop' : (string) $homeHeroProduct['name'];
$homeHeroUrl = $homeHeroProduct === null ? edigit_url('boutique') : edigit_home_product_url($homeHeroProduct);
$homeHeroImage = $homeHeroProduct === null ? edigit_url('img/logo.png') : edigit_home_image_url($homeHeroProduct);
if ($homeHeroProduct !== null && ($homeHeroProduct['image'] ?? '') === 'img/products/angel-moon.jpg') {
    $homeHeroImage = edigit_url('img/products/optimized/angel-moon-640.webp');
}
$homeHeroCategory = $homeHeroProduct === null
    ? 'Boutique'
    : ($homeCategoryLabels[(string) ($homeHeroProduct['category'] ?? '')] ?? 'Produit');
?>
<!DOCTYPE html>
<html lang="fr">

<head>
    <meta charset="UTF-8">
    <meta name="msvalidate.01" content="8F073072D5EABBF3545024D575D2FBEC">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta http-equiv="X-UA-Compatible" content="ie=edge">
    <?php edigit_render_seo([
        'title' => 'E-Digit Shop | Boutique en ligne, formations et produits bien-être',
        'description' => 'Découvrez E-Digit Shop, votre boutique en ligne pour produits bien-être, formations digitales, eBooks, consultations et accompagnement business.',
        'keywords' => 'E-Digit Shop, boutique en ligne, produits bien-être, formations digitales, eBooks, consultation, Bzzworld, achat en ligne',
        'path' => '/',
        'ogTitle' => 'E-Digit Shop | Boutique en ligne et services',
        'ogDescription' => 'Produits bien-être, formations digitales, consultations, eBooks et solutions pour vendre en ligne.',
        'structuredData' => [[
            '@context' => 'https://schema.org',
            '@type' => 'OnlineStore',
            '@id' => edigit_url('/') . '#store',
            'name' => 'E-Digit shop',
            'url' => edigit_url('/'),
            'image' => edigit_url('img/brand/e-digit-brand-hero.png'),
            'description' => 'Boutique E-Digit Shop : produits BZZWORLD, formations digitales, ebooks et consultations, avec des tarifs selon le pays.',
            'telephone' => '+243849268413',
            'email' => 'centreeaide@gmail.com',
            'address' => [
                '@type' => 'PostalAddress',
                'addressLocality' => 'Kinshasa',
                'addressCountry' => 'CD',
            ],
        ]],
    ]); ?>

    <!-- Google Font -->
    <link rel="stylesheet" href="css/fonts-local.css?v=20260928-security1">

    <!-- Css Styles -->
    <link rel="stylesheet" href="css/bootstrap-4.6.2.min.css" type="text/css">
    <link rel="stylesheet" href="css/font-awesome.min.css" type="text/css">
    <link rel="stylesheet" href="css/elegant-icons.css" type="text/css">
    <link rel="stylesheet" href="css/jquery-ui-1.14.2.min.css" type="text/css">
    <link rel="stylesheet" href="css/magnific-popup-1.2.0.css" type="text/css">
    <link rel="stylesheet" href="css/owl.carousel.min.css" type="text/css">
    <link rel="stylesheet" href="css/slicknav.min.css" type="text/css">
    <link rel="stylesheet" href="css/style.css?v=20261108-world1" type="text/css">
    <link rel="stylesheet" href="css/site-motion.css?v=20260924-motion1" type="text/css">
    <link rel="stylesheet" href="css/ehouse-project.css?v=20261208-ehouse1" type="text/css">
</head>

<body class="home-page">
    <!-- Page Preloder -->
    <div id="preloder">
        <div class="loader"></div>
    </div>

    <!-- Offcanvas Menu Begin -->
    <div class="offcanvas-menu-overlay"></div>
    <div class="offcanvas-menu-wrapper">
        <div class="offcanvas__close">+</div>
        <ul class="offcanvas__widget">
            <li><span class="icon_search search-switch"></span></li>
            <li><a href="./shop.php"><span class="icon_heart_alt"></span>
                <div class="tip">0</div>
            </a></li>
            <li><a href="./shop.php"><span class="icon_bag_alt"></span>
                <div class="tip">0</div>
            </a></li>
        </ul>
        <div class="offcanvas__logo">
            <a href="./index.php"><img src="img/logo.png" alt=""></a>
        </div>
        <div id="mobile-menu-wrap"></div>
        <div class="offcanvas__auth">
                            <a href="./account.php">Compte</a>
                            <a href="./consultation.php">Consultation</a>
        </div>
    </div>
    <!-- Offcanvas Menu End -->

    <!-- Header Section Begin -->
    <header class="header">
        <div class="container-fluid">
            <div class="row">
                <div class="col-xl-3 col-lg-2">
                    <div class="header__logo">
                        <a href="./index.php"><img src="img/logo.png" alt=""></a>
                    </div>
                </div>
                <div class="col-xl-6 col-lg-7">
                    <nav class="header__menu">
                        <ul>
                            <li class="active"><a href="./index.php">Accueil</a></li>
                            <li><a href="./shop.php">Boutique</a></li>
                            <li><a href="./consultation.php">Consultation</a></li>
                            <li><a href="./account.php">Compte</a></li>
                            <li><a href="./contact.php">Contact</a></li>
                        </ul>
                    </nav>
                </div>
                <div class="col-lg-3">
                    <div class="header__right">
                        <div class="header__right__auth">
                            <a href="./account.php">Compte</a>
                            <a href="./consultation.php">Consultation</a>
                        </div>
                        <ul class="header__right__widget">
                            <li><span class="icon_search search-switch"></span></li>
                            <li><a href="./shop.php"><span class="icon_heart_alt"></span>
                                <div class="tip">0</div>
                            </a></li>
                            <li><a href="./shop.php"><span class="icon_bag_alt"></span>
                                <div class="tip">0</div>
                            </a></li>
                        </ul>
                    </div>
                </div>
            </div>
            <div class="canvas__open">
                <i class="fa fa-bars"></i>
            </div>
        </div>
    </header>
    <!-- Header Section End -->

    <!-- Homepage composition -->
<main id="main-content">
    <section class="categories home-hero" aria-label="Découvrir E-Digit Shop">
        <div class="container-fluid">
            <div class="row bzz-hero-grid">
                <div class="col-lg-6">
                    <div class="bzz-hero-copy">
                        <span class="bzz-kicker">Boutique en ligne · Tarifs selon le pays</span>
                        <h1>E-Digit Shop, des découvertes à portée de main.</h1>
                        <p>Parcourez les produits, formations et eBooks. Consultez les prix et les BV, puis confirmez votre commande avec un conseiller.</p>
                        <div class="bzz-hero-actions">
                            <a class="bzz-primary-link" href="./shop.php">Explorer la boutique <span aria-hidden="true">↗</span></a>
                            <a class="bzz-secondary-link" href="./contact.php">Nous contacter</a>
                        </div>
                    </div>
                </div>
                <div class="col-lg-6">
                    <div class="bzz-hero-stage">
                        <a class="bzz-hero-feature bzz-hero-feature--product" href="<?= edigit_home_h($homeHeroUrl) ?>">
                            <div class="bzz-hero-product-card">
                                <img src="<?= edigit_home_h($homeHeroImage) ?>" width="640" height="640" alt="<?= edigit_home_h($homeHeroName) ?> présenté par E-Digit Shop" fetchpriority="high">
                                <strong><?= edigit_home_h($homeHeroName) ?></strong>
                                <small><?= edigit_home_h($homeHeroCategory) ?> · <?= $homeHeroProduct === null ? 'Explorer la boutique' : 'Voir la fiche produit' ?></small>
                            </div>
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <section class="home-assurance" aria-label="Commander avec E-Digit Shop">
        <div class="container">
            <ul class="home-assurance__list">
                <li><span class="home-assurance__icon" aria-hidden="true"><i class="fa fa-map-marker"></i></span><span><strong>Conseils clients</strong><small>Accompagnement avant commande</small></span></li>
                <li><span class="home-assurance__icon" aria-hidden="true"><i class="fa fa-list-alt"></i></span><span><strong>Informations visibles</strong><small>Prix, BV et disponibilité</small></span></li>
                <li><span class="home-assurance__icon" aria-hidden="true"><i class="fa fa-whatsapp"></i></span><span><strong>Commande accompagnée</strong><small>Échange avec un conseiller</small></span></li>
                <li><span class="home-assurance__icon" aria-hidden="true"><i class="fa fa-check-circle-o"></i></span><span><strong>Avant paiement</strong><small>Livraison et stock à confirmer</small></span></li>
            </ul>
        </div>
    </section>

    <section class="home-universes" aria-labelledby="home-universes-title">
        <div class="container">
            <div class="home-section-head">
                <div><span class="home-section-head__eyebrow">Parcourez la boutique</span><h2 id="home-universes-title">Chaque envie a son univers.</h2></div>
                <a href="./shop.php">Voir tout le catalogue <span aria-hidden="true">↗</span></a>
            </div>
            <div class="home-universes__grid">
                <a class="home-universe-card" href="<?= edigit_home_h(edigit_url(isset($homeCategoryLabels['nutrition']) ? 'categorie/nutrition' : 'boutique')) ?>">
                    <span class="home-universe-card__image"><img src="img/products/optimized/alphavmax-640.webp" width="640" height="640" alt="Produit Alpha VMax, univers Nutrition" loading="lazy"></span>
                    <span class="home-universe-card__label">Nutrition <span aria-hidden="true">↗</span></span>
                </a>
                <a class="home-universe-card" href="<?= edigit_home_h(edigit_url(isset($homeCategoryLabels['beauty']) ? 'categorie/beauty' : 'boutique')) ?>">
                    <span class="home-universe-card__image"><img src="img/products/optimized/angel-moon-640.webp" width="640" height="640" alt="Produit Angel Moon, univers Beauty" loading="lazy"></span>
                    <span class="home-universe-card__label">Beauty <span aria-hidden="true">↗</span></span>
                </a>
                <a class="home-universe-card" href="<?= edigit_home_h(edigit_url(isset($homeCategoryLabels['living']) ? 'categorie/living' : 'boutique')) ?>">
                    <span class="home-universe-card__image"><img src="img/products/optimized/ismart-s3-640.webp" width="640" height="640" alt="Produit iSMART S3, univers Living" loading="lazy"></span>
                    <span class="home-universe-card__label">Living <span aria-hidden="true">↗</span></span>
                </a>
                <a class="home-universe-card" href="./formations.php">
                    <span class="home-universe-card__image"><img src="img/formations/formation-vente-en-ligne.webp" width="900" height="900" alt="Formation à la vente en ligne" loading="lazy"></span>
                    <span class="home-universe-card__label">Formations <span aria-hidden="true">↗</span></span>
                </a>
                <a class="home-universe-card" href="./livres-ebooks.php">
                    <span class="home-universe-card__image"><img src="img/ebooks/guide-vente-en-ligne.webp" width="900" height="900" alt="Guide pratique de la vente en ligne" loading="lazy"></span>
                    <span class="home-universe-card__label">Livres &amp; eBooks <span aria-hidden="true">↗</span></span>
                </a>
            </div>
        </div>
    </section>

    <section class="home-announcement" aria-labelledby="home-announcement-title">
        <div class="container">
            <div class="home-announcement__panel">
                <div class="home-announcement__content">
                    <span class="home-announcement__eyebrow"><i class="fa fa-bullhorn" aria-hidden="true"></i> Recrutement</span>
                    <h2 id="home-announcement-title">E-Digit recrute des stagiaires dans les métiers du numérique.</h2>
                    <p>Création de contenu, montage vidéo, community management et voix off. Découvrez les modalités avant de postuler.</p>
                </div>
                <a class="home-announcement__link" href="./annonces.php">Voir l’annonce <i class="fa fa-arrow-right" aria-hidden="true"></i></a>
            </div>
        </div>
    </section>

    <section class="product spad" id="selection">
        <div class="container">
            <div class="row home-products-head">
                <div class="col-lg-5 col-md-5">
                    <div class="section-title"><span class="home-section-head__eyebrow">À découvrir</span><h2>Sélection boutique</h2><p>Découvrez les fiches, les prix et les BV avant de faire votre choix.</p></div>
                </div>
                <div class="col-lg-7 col-md-7"><ul class="filter__controls" aria-label="Catégories de la boutique">
                    <li><a class="text-reset" href="<?= edigit_home_h(edigit_url('boutique')) ?>">Tout voir</a></li>
                    <?php foreach ($homeCategories as $homeCategory): ?>
                    <li><a class="text-reset" href="<?= edigit_home_h(edigit_url('categorie/' . rawurlencode((string) $homeCategory['id']))) ?>"><?= edigit_home_h((string) $homeCategory['label']) ?></a></li>
                    <?php endforeach; ?>
                </ul></div>
            </div>
            <div class="row property__gallery" aria-live="polite">
                <?php foreach (array_slice($homeProducts, 0, 4) as $homeFeatured): ?>
                <?php
                    $homeFeaturedName = (string) ($homeFeatured['name'] ?? 'Produit');
                    $homeFeaturedUrl = edigit_home_product_url($homeFeatured);
                    $homeFeaturedShort = trim((string) ($homeFeatured['short'] ?? ''));
                    $homeFeaturedCategory = $homeCategoryLabels[(string) ($homeFeatured['category'] ?? '')] ?? (string) ($homeFeatured['category'] ?? 'Produit');
                    $homeFeaturedBv = $homeFeatured['bv'] ?? null;
                    $homeFeaturedStock = trim((string) ($homeFeatured['stock'] ?? 'À confirmer')) ?: 'À confirmer';
                ?>
                <div class="col-lg-3 col-md-4 col-sm-6">
                    <article class="product__item bzz-product-card">
                        <a class="product__item__pic bzz-product-media" href="<?= edigit_home_h($homeFeaturedUrl) ?>" aria-label="Voir <?= edigit_home_h($homeFeaturedName) ?>">
                            <span class="bzz-card-placeholder"><img src="<?= edigit_home_h(edigit_home_image_url($homeFeatured)) ?>" alt="<?= edigit_home_h($homeFeaturedName) ?>" loading="lazy" decoding="async"></span>
                            <span class="bzz-product-quick">Voir le détail</span>
                        </a>
                        <div class="product__item__text">
                            <div class="bzz-product-meta"><span><?= edigit_home_h($homeFeaturedCategory) ?></span><?php if (is_numeric($homeFeaturedBv)): ?><span><?= edigit_home_h(number_format((float) $homeFeaturedBv, 0, ',', ' ')) ?> BV</span><?php endif; ?></div>
                            <h6><a href="<?= edigit_home_h($homeFeaturedUrl) ?>"><?= edigit_home_h($homeFeaturedName) ?></a></h6>
                            <?php if ($homeFeaturedShort !== ''): ?><p class="bzz-product-short"><?= edigit_home_h($homeFeaturedShort) ?></p><?php endif; ?>
                            <p class="bzz-product-stock"><?= edigit_home_h($homeFeaturedStock) ?></p>
                            <div class="bzz-product-bottom"><div class="product__price"><?= edigit_home_h(edigit_home_price($homeFeatured)) ?></div></div>
                        </div>
                    </article>
                </div>
                <?php endforeach; ?>
                <?php if ($homeProducts === []): ?><div class="col-12"><p>Découvrez les produits dans <a href="<?= edigit_home_h(edigit_url('boutique')) ?>">la boutique</a>.</p></div><?php endif; ?>
            </div>
            <p class="home-bv-note">BV signifie « Business Volume » : c’est une unité commerciale du réseau, pas une devise ni une garantie de revenu. <a href="./conditions-vente.php">En savoir plus</a>.</p>
            <div class="home-products-more"><a href="./shop.php">Explorer tous les produits <span aria-hidden="true">↗</span></a></div>
        </div>
    </section>

    <?php require __DIR__ . '/includes/ehouse-project.php'; ?>

    <section class="home-editorial" aria-labelledby="home-editorial-title">
        <div class="container">
            <div class="home-editorial__panel">
                <div class="home-editorial__copy">
                    <span class="home-section-head__eyebrow">Une commande à votre rythme</span>
                    <h2 id="home-editorial-title">Choisissez en ligne.<br><em>Confirmons ensemble.</em></h2>
                    <p>Ajoutez vos articles au panier, puis échangez avec un conseiller pour vérifier la disponibilité, la livraison et les modalités avant paiement.</p>
                    <a href="./shop.php">Découvrir la boutique <span aria-hidden="true">↗</span></a>
                </div>
                <div class="home-editorial__visual"><img src="img/formations/formation-vente-en-ligne.webp" width="900" height="900" alt="Deux personnes consultent une boutique en ligne" loading="lazy"></div>
            </div>
        </div>
    </section>
</main>

<!-- Footer Section Begin -->
<footer class="footer">
    <div class="container home-footer-fallback">
        <p>E-Digit Shop · Kinshasa, RDC</p>
        <p><a href="./shop.php">Boutique</a> · <a href="./contact.php">Contact</a> · <a href="./a-propos">À propos</a> · <a href="./conditions-utilisation">Conditions d’utilisation</a> · <a href="./confidentialite.php">Confidentialité</a></p>
    </div>
</footer>
<!-- Footer Section End -->

<!-- Search Begin -->
<div class="search-model">
    <div class="h-100 d-flex align-items-center justify-content-center">
        <div class="search-close-switch">+</div>
        <form class="search-model-form">
            <input type="text" id="search-input" placeholder="Rechercher un produit, une formation ou un ebook...">
        </form>
    </div>
</div>
<!-- Search End -->

<!-- Js Plugins -->
<script src="js/jquery-3.7.1.min.js"></script>
<script src="js/bootstrap-4.6.2.bundle.min.js"></script>
<script src="js/jquery.magnific-popup-1.2.0.min.js"></script>
<script src="js/jquery-ui-1.14.2.min.js"></script>
<script src="js/mixitup.min.js"></script>
<script src="js/jquery.countdown.min.js"></script>
<script src="js/jquery.slicknav.js"></script>
<script src="js/owl.carousel.min.js"></script>
<script src="js/jquery.nicescroll.min.js"></script>
<script src="js/bzzworld-products.js?v=20261108-world1"></script>
<script src="js/edigit-api.js?v=20260928-security1"></script>
<script src="js/bzzworld-store.js?v=20261108-world1"></script>
<script src="js/main.js?v=20260928-security1"></script>
    <script src="js/site-motion.js?v=20260928-security1" defer></script>
<script src="/js/webmcp-public.js" defer></script>
</body>

</html>
