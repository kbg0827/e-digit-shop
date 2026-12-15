<?php
require_once __DIR__ . '/includes/seo.php';
require_once __DIR__ . '/php-api/catalog.php';

function edigit_h(string $value): string
{
    return htmlspecialchars($value, ENT_QUOTES, 'UTF-8');
}

function edigit_product_slug_from_request(): string
{
    $queryValue = $_GET['product'] ?? '';
    $querySlug = is_string($queryValue) ? trim($queryValue) : '';
    if ($querySlug !== '' && !preg_match('/^[a-z0-9-]{1,160}$/D', $querySlug)) return '__invalid__';
    if ($querySlug !== '') {
        return $querySlug;
    }

    $path = parse_url($_SERVER['REQUEST_URI'] ?? '', PHP_URL_PATH) ?: '';
    if (preg_match('#/produit/([a-z0-9-]+)/?$#i', $path, $matches)) {
        return strtolower($matches[1]);
    }

    return '';
}

function edigit_catalog_for_seo(): array
{
    try {
        $pdo = db();
        return [
            'products' => catalog_products($pdo),
            'categories' => $pdo->query('SELECT id, label FROM categories ORDER BY label')->fetchAll(),
            'markets' => $pdo->query('SELECT id, currency, currency_label AS currencyLabel FROM markets')->fetchAll(),
        ];
    } catch (Throwable $exception) {
        error_log('[product-page] ' . $exception->getMessage());
        $seed = load_seed_catalog();
        $seed['products'] = array_map(
            static fn(array $product, int $index): array => normalize_product($product, $index * 10),
            $seed['products'],
            array_keys($seed['products'])
        );
        $seed['products'] = array_values(array_filter($seed['products'], static fn(array $product): bool => !empty($product['active'])));
        return $seed;
    }
}

function edigit_product_public_url(array $product): string
{
    $slug = edigit_product_slug($product);
    return edigit_url('produit/' . rawurlencode($slug));
}

function edigit_product_image(array $product): string
{
    $image = catalog_public_url((string) ($product['image'] ?? ''), true);
    return $image !== '' ? $image : 'img/logo.png';
}

function edigit_product_price_label(array $product, string $currencyLabel = 'USD'): string
{
    if (isset($product['prices']['rdc']) && is_numeric($product['prices']['rdc'])) {
        $price = (float) $product['prices']['rdc'];
        return number_format($price, fmod($price, 1) === 0.0 ? 0 : 2, ',', ' ') . ' ' . $currencyLabel;
    }
    if (isset($product['price']) && is_numeric($product['price'])) {
        $price = (float) $product['price'];
        return number_format($price, fmod($price, 1) === 0.0 ? 0 : 2, ',', ' ') . ' ' . $currencyLabel;
    }
    return trim((string) ($product['priceLabel'] ?? 'Prix sur demande')) ?: 'Prix sur demande';
}

$catalog = edigit_catalog_for_seo();
$products = $catalog['products'];
$slug = edigit_product_slug_from_request();
$product = null;
foreach ($products as $candidate) {
    if ($slug !== '' && ((string) ($candidate['id'] ?? '') === $slug || slugify((string) ($candidate['name'] ?? '')) === $slug || edigit_product_slug($candidate) === $slug)) {
        $product = $candidate;
        break;
    }
}
if ($product === null) {
    require __DIR__ . '/404.php';
    exit;
}
$productName = (string) $product['name'];
$productUrl = edigit_product_public_url($product);
$requestPath = parse_url((string) ($_SERVER['REQUEST_URI'] ?? ''), PHP_URL_PATH) ?: '';
$canonicalPath = '/produit/' . edigit_product_slug($product);
if ($requestPath !== $canonicalPath) {
    header('Location: ' . $productUrl, true, 301);
    exit;
}
$productImage = edigit_product_image($product);
$productImageUrl = str_starts_with($productImage, 'https://') ? $productImage : edigit_url($productImage);
$rdcMarket = null;
foreach ($catalog['markets'] ?? [] as $market) {
    if (($market['id'] ?? '') === 'rdc') {
        $rdcMarket = $market;
        break;
    }
}
$rdcCurrency = strtoupper(trim((string) ($rdcMarket['currency'] ?? $catalog['config']['currency'] ?? '')));
$rdcCurrencyLabel = trim((string) ($rdcMarket['currencyLabel'] ?? $rdcCurrency));
$priceLabel = edigit_product_price_label($product, $rdcCurrencyLabel);
$scriptDirectory = str_replace('\\', '/', dirname((string) ($_SERVER['SCRIPT_NAME'] ?? '/')));
$requestBaseHref = rtrim($scriptDirectory === '.' ? '' : $scriptDirectory, '/') . '/';
$description = trim((string) ($product['description'] ?? ''));
$short = trim((string) ($product['short'] ?? ''));
if ($short === '') {
    $short = 'Découvrez ' . $productName . ' chez E-Digit Shop.';
}
if ($description === '') {
    $description = $short;
}
$stock = trim((string) ($product['stock'] ?? 'À confirmer')) ?: 'À confirmer';
$category = trim((string) ($product['badge'] ?? $product['category'] ?? 'Produit')) ?: 'Produit';
$categoryId = (string) ($product['category'] ?? '');
$categoryLabel = '';
foreach ($catalog['categories'] ?? [] as $catalogCategory) {
    if ((string) ($catalogCategory['id'] ?? '') === $categoryId) {
        $categoryLabel = (string) ($catalogCategory['label'] ?? $categoryId);
        break;
    }
}
$categoryUrl = $categoryLabel !== '' ? edigit_url('categorie/' . rawurlencode($categoryId)) : '';
$isWellnessCategory = in_array($categoryId, ['nutrition', 'beauty', 'living'], true);
$breadcrumbs = ['Accueil' => '/', 'Boutique' => 'boutique'];
if ($categoryUrl !== '') {
    $breadcrumbs[$categoryLabel] = 'categorie/' . rawurlencode($categoryId);
}
$breadcrumbs[$productName] = 'produit/' . rawurlencode(edigit_product_slug($product));
$highlights = array_values(array_filter(array_map(
    static fn($highlight): string => trim((string) $highlight),
    is_array($product['highlights'] ?? null) ? $product['highlights'] : []
)));
$composition = is_array($product['composition'] ?? null) ? $product['composition'] : empty_product_composition();
$compositionSourceUrl = catalog_public_url((string) ($composition['sourceUrl'] ?? ''));
$compositionVerifiedAt = trim((string) ($composition['verifiedAt'] ?? ''));
$hasVerifiedComposition = trim((string) ($composition['officialIngredients'] ?? '')) !== ''
    && $compositionSourceUrl !== '' && $compositionVerifiedAt !== '';
$relatedProducts = array_slice(array_values(array_filter(
    $products,
    static fn(array $item): bool => (string) ($item['id'] ?? '') !== (string) $product['id']
        && (string) ($item['category'] ?? '') === $categoryId
)), 0, 4);
$rdcPrice = $product['prices']['rdc'] ?? $product['price'] ?? null;
$hasNumericPrice = is_numeric($rdcPrice);
$whatsappOrderMessage = implode("\n", [
    'Bonjour E-Digit Shop,',
    'Je souhaite commander ce produit.',
    '',
    'Produit: ' . $productName,
    'Prix: ' . $priceLabel,
    'Categorie: ' . $category,
    'Lien: ' . $productUrl,
]);
$whatsappAdviceMessage = implode("\n", [
    'Bonjour E-Digit Shop,',
    'J aimerais avoir un conseil avant de commander ce produit.',
    '',
    'Produit: ' . $productName,
    'Prix: ' . $priceLabel,
    'Categorie: ' . $category,
    'Lien: ' . $productUrl,
]);
$whatsappOrderUrl = 'https://wa.me/243849268413?text=' . rawurlencode($whatsappOrderMessage);
$whatsappAdviceUrl = 'https://wa.me/243991768556?text=' . rawurlencode($whatsappAdviceMessage);

$productSchema = [
    '@context' => 'https://schema.org',
    '@type' => 'Product',
    '@id' => $productUrl . '#product',
    'name' => $productName,
];
$sku = trim((string) ($product['sku'] ?? ''));
if ($sku !== '') {
    $productSchema['sku'] = $sku;
}
if (trim((string) ($product['image'] ?? '')) !== '' && catalog_public_url((string) $product['image'], true) !== '') {
    $productSchema['image'] = [$productImageUrl];
}
if ($description !== '' || $short !== '') {
    $productSchema['description'] = $description !== '' ? $description : $short;
}
if ($hasNumericPrice && preg_match('/^[A-Z]{3}$/D', $rdcCurrency)) {
    $productSchema['offers'] = [
        '@type' => 'Offer',
        'url' => $productUrl,
        'priceCurrency' => $rdcCurrency,
        'eligibleRegion' => 'CD',
        'price' => (string) (float) $rdcPrice,
        'seller' => [
            '@id' => edigit_url('/') . '#organization',
        ],
    ];
    if (isset($product['quantity']) && is_numeric($product['quantity'])) {
        if ((int) $product['quantity'] > 0) {
            $productSchema['offers']['availability'] = 'https://schema.org/InStock';
        } elseif (preg_match('/^(?:rupture de stock|indisponible)$/iu', $stock)) {
            $productSchema['offers']['availability'] = 'https://schema.org/OutOfStock';
        }
    }
}

$seoDescription = mb_strlen($short) <= 160
    ? $short
    : rtrim(mb_substr($short, 0, 159)) . '…';
?>
<!DOCTYPE html>
<html lang="fr">

<head>
    <meta charset="UTF-8">
    <base href="<?= edigit_h($requestBaseHref) ?>">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta http-equiv="X-UA-Compatible" content="ie=edge">
    <?php edigit_render_seo([
        'title' => $productName . ' : caractéristiques et prix | E-Digit Shop',
        'description' => $seoDescription,
        'keywords' => implode(', ', array_filter([$productName, $categoryLabel, 'E-Digit Shop', 'boutique en ligne', 'achat en ligne'])),
        'canonical' => $productUrl,
        'type' => 'product',
        'image' => $productImageUrl,
        'structuredData' => [
            edigit_breadcrumb_schema($breadcrumbs),
            $productSchema,
        ],
    ]); ?>

    <link rel="stylesheet" href="css/fonts-local.css?v=20260928-security1">
    <link rel="stylesheet" href="<?= edigit_h(edigit_asset('css/bootstrap-4.6.2.min.css')) ?>" type="text/css">
    <link rel="stylesheet" href="<?= edigit_h(edigit_asset('css/font-awesome.min.css')) ?>" type="text/css">
    <link rel="stylesheet" href="<?= edigit_h(edigit_asset('css/elegant-icons.css')) ?>" type="text/css">
    <link rel="stylesheet" href="<?= edigit_h(edigit_asset('css/jquery-ui-1.14.2.min.css')) ?>" type="text/css">
    <link rel="stylesheet" href="<?= edigit_h(edigit_asset('css/magnific-popup-1.2.0.css')) ?>" type="text/css">
    <link rel="stylesheet" href="<?= edigit_h(edigit_asset('css/owl.carousel.min.css')) ?>" type="text/css">
    <link rel="stylesheet" href="<?= edigit_h(edigit_asset('css/slicknav.min.css')) ?>" type="text/css">
    <link rel="stylesheet" href="<?= edigit_h(edigit_asset('css/style.css?v=20261108-world1')) ?>" type="text/css">
    <link rel="stylesheet" href="css/site-motion.css?v=20260924-motion1" type="text/css">
</head>

<body>
    <div id="preloder"><div class="loader"></div></div>

    <div class="offcanvas-menu-overlay"></div>
    <div class="offcanvas-menu-wrapper">
        <div class="offcanvas__close">+</div>
        <ul class="offcanvas__widget"></ul>
        <div class="offcanvas__logo"><a href="<?= edigit_h(edigit_url('/')) ?>"><img src="img/logo.png" alt="E-Digit Shop"></a></div>
        <div id="mobile-menu-wrap"></div>
        <div class="offcanvas__auth"></div>
    </div>

    <header class="header">
        <div class="container-fluid">
            <div class="row">
                <div class="col-xl-3 col-lg-2"><div class="header__logo"><a href="<?= edigit_h(edigit_url('/')) ?>"><img src="img/logo.png" alt="E-Digit Shop"></a></div></div>
                <div class="col-xl-6 col-lg-7"><nav class="header__menu"><ul><li><a href="<?= edigit_h(edigit_url('/')) ?>">Accueil</a></li><li class="active"><a href="<?= edigit_h(edigit_url('boutique')) ?>">Boutique</a></li><li><a href="<?= edigit_h(edigit_url('consultation')) ?>">Formation &amp; Consultation</a></li><li><a href="<?= edigit_h(edigit_url('a-propos')) ?>">À propos</a></li><li><a href="<?= edigit_h(edigit_url('contact')) ?>">Contact</a></li></ul></nav></div>
                <div class="col-lg-3"><div class="header__right"><div class="header__right__auth"></div><ul class="header__right__widget"></ul></div></div>
            </div>
            <div class="canvas__open"><i class="fa fa-bars"></i></div>
        </div>
    </header>

    <div class="breadcrumb-option">
        <div class="container">
            <div class="row">
                <div class="col-lg-12">
                    <div class="breadcrumb__links">
                        <a href="<?= edigit_h(edigit_url('/')) ?>"><i class="fa fa-home"></i> Accueil</a>
                        <a href="<?= edigit_h(edigit_url('boutique')) ?>">Boutique</a>
                        <?php if ($categoryUrl !== ''): ?><a href="<?= edigit_h($categoryUrl) ?>"><?= edigit_h($categoryLabel) ?></a><?php endif; ?>
                        <span><?= edigit_h($productName) ?></span>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <section class="product-details spad">
        <div class="container">
            <div class="row bzz-detail-shell">
                <div class="col-lg-6">
                    <div class="bzz-detail-media">
                        <img src="<?= edigit_h($productImage) ?>" alt="<?= edigit_h($productName) ?> chez E-Digit Shop" loading="eager" decoding="async">
                    </div>
                </div>
                <div class="col-lg-6">
                    <div class="product__details__text bzz-detail-text">
                        <span class="bzz-detail-kicker"><?= edigit_h($category) ?></span>
                        <h1><?= edigit_h($productName) ?><span>E-Digit Shop - fiche produit</span></h1>
                        <p><?= edigit_h($short) ?></p>
                        <div class="product__details__price"><?= edigit_h($priceLabel) ?><?php if (!empty($product['bv'])): ?><span class="bzz-bv"><?= edigit_h((string) $product['bv']) ?> BV</span><?php endif; ?></div>
                        <div class="product__details__button">
                            <div class="quantity"><span>Quantité :</span><div class="bzz-qty"><button type="button" data-detail-dec>-</button><input id="bzz-detail-qty" type="text" value="1"><button type="button" data-detail-inc>+</button></div></div>
                            <a class="cart-btn bzz-detail-whatsapp" href="./checkout.php" data-order-product="<?= edigit_h((string) $product['id']) ?>"><i class="fa fa-whatsapp"></i> Commander sur WhatsApp</a>
                            <button type="button" class="cart-btn" data-add-to-cart="<?= edigit_h((string) $product['id']) ?>" data-quantity-input="#bzz-detail-qty"><span class="icon_bag_alt"></span> Ajouter au panier</button>
                            <a class="cart-btn bzz-detail-advice" href="<?= edigit_h($whatsappAdviceUrl) ?>" target="_blank" rel="noopener"><i class="fa fa-comments-o"></i> Demander conseil</a>
                        </div>
                        <div class="product__details__widget bzz-detail-widget">
                            <ul>
                                <li><span>Disponibilité :</span><p><?= edigit_h($stock) ?></p></li>
                                <li><span>Commande :</span><p>Validation en ligne puis confirmation WhatsApp par E-Digit Shop.</p></li>
                                <li><span>Remise / livraison :</span><p>Modalités confirmées avant la validation de la commande.</p></li>
                            </ul>
                        </div>
                    </div>
                </div>
                <div class="col-lg-12">
                    <div class="product__details__tab bzz-detail-tabs">
                        <ul class="nav nav-tabs" role="tablist">
                            <li class="nav-item"><a class="nav-link active" data-toggle="tab" href="#tabs-1" role="tab">Description</a></li>
                            <?php if ($highlights !== []): ?>
                            <li class="nav-item"><a class="nav-link" data-toggle="tab" href="#tabs-2" role="tab">Points clés</a></li>
                            <?php endif; ?>
                            <?php if ($isWellnessCategory): ?>
                            <li class="nav-item"><a class="nav-link" data-toggle="tab" href="#tabs-3" role="tab">Précautions</a></li>
                            <?php endif; ?>
                        </ul>
                        <div class="tab-content">
                            <div class="tab-pane active" id="tabs-1" role="tabpanel">
                                <h2><?= edigit_h($productName) ?> chez E-Digit Shop</h2>
                                <p><?= edigit_h($description) ?></p>
                            </div>
                            <?php if ($highlights !== []): ?>
                            <div class="tab-pane" id="tabs-2" role="tabpanel">
                                <h2>Informations utiles</h2>
                                <ul class="bzz-highlights">
                                    <?php foreach ($highlights as $highlight): ?>
                                        <li><?= edigit_h((string) $highlight) ?></li>
                                    <?php endforeach; ?>
                                </ul>
                            </div>
                            <?php endif; ?>
                            <?php if ($isWellnessCategory): ?>
                            <div class="tab-pane" id="tabs-3" role="tabpanel">
                                <h2>Conseils et consommation responsable</h2>
                                <p>Les informations présentées servent à mieux orienter votre choix. Elles ne remplacent pas un avis médical, un diagnostic ou une prescription. Pour les produits de bien-être, demandez conseil à un professionnel de santé en cas de situation particulière, grossesse, traitement en cours ou doute.</p>
                                <p><a class="site-btn" href="<?= edigit_h(edigit_url('contact')) ?>">Demander conseil</a></p>
                            </div>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
                <div class="col-lg-12">
                    <?php if ($hasVerifiedComposition): ?>
                    <section class="bzz-product-assistant" aria-labelledby="product-assistant-title">
                        <div class="bzz-product-assistant__heading">
                            <span class="bzz-detail-kicker">Assistant produit</span>
                            <h2 id="product-assistant-title">Posez une question sur la composition</h2>
                            <p>Réponses basées seulement sur la fiche officielle vérifiée le <?= edigit_h($compositionVerifiedAt) ?>. L’assistant ne remplace pas un professionnel de santé.</p>
                        </div>
                        <details class="bzz-product-composition">
                            <summary>Voir la composition officielle</summary>
                            <dl>
                                <div><dt>Composition</dt><dd><?= edigit_h((string) $composition['officialIngredients']) ?></dd></div>
                                <?php if (trim((string) ($composition['activeIngredients'] ?? '')) !== ''): ?><div><dt>Principes actifs déclarés</dt><dd><?= edigit_h((string) $composition['activeIngredients']) ?></dd></div><?php endif; ?>
                                <?php if (trim((string) ($composition['servingInfo'] ?? '')) !== ''): ?><div><dt>Portion / dosage indiqué</dt><dd><?= edigit_h((string) $composition['servingInfo']) ?></dd></div><?php endif; ?>
                                <?php if (trim((string) ($composition['allergens'] ?? '')) !== ''): ?><div><dt>Allergènes</dt><dd><?= edigit_h((string) $composition['allergens']) ?></dd></div><?php endif; ?>
                                <?php if (trim((string) ($composition['precautions'] ?? '')) !== ''): ?><div><dt>Précautions</dt><dd><?= edigit_h((string) $composition['precautions']) ?></dd></div><?php endif; ?>
                            </dl>
                            <a href="<?= edigit_h($compositionSourceUrl) ?>" target="_blank" rel="noopener">Consulter la source fabricant</a>
                        </details>
                        <form class="bzz-product-assistant__form" data-product-assistant-form data-product-id="<?= edigit_h((string) $product['id']) ?>">
                            <label for="product-assistant-question">Votre question</label>
                            <textarea id="product-assistant-question" name="question" rows="3" maxlength="1000" required placeholder="Ex. Quels principes actifs sont déclarés pour ce produit ?"></textarea>
                            <button class="site-btn" type="submit">Demander à l’assistant</button>
                            <p class="bzz-product-assistant__status" data-product-assistant-status aria-live="polite"></p>
                        </form>
                        <div class="bzz-product-assistant__answer" data-product-assistant-answer hidden aria-live="polite">
                            <strong>Réponse de l’assistant</strong><p data-product-assistant-answer-text></p><p data-product-assistant-answer-source></p>
                        </div>
                    </section>
                    <?php else: ?>
                    <section class="bzz-product-assistant bzz-product-assistant--pending" aria-label="Assistant produit">
                        <div class="bzz-product-assistant__heading"><span class="bzz-detail-kicker">Assistant produit</span><h2>Composition en cours de validation</h2></div>
                        <p>L’assistant répond uniquement à partir d’une composition officielle, d’une source fabricant et d’une date de vérification. Ces informations ne sont pas encore validées pour ce produit.</p>
                    </section>
                    <?php endif; ?>
                </div>
            </div>
            <?php if ($relatedProducts !== []): ?>
            <div class="row bzz-related-row">
                <div class="col-lg-12 text-center"><div class="related__title"><h2>Produits liés</h2></div></div>
                <?php foreach ($relatedProducts as $related): ?>
                    <div class="col-lg-3 col-md-4 col-sm-6">
                        <div class="product__item bzz-product-card">
                            <a class="product__item__pic bzz-product-media" href="<?= edigit_h(edigit_product_public_url($related)) ?>">
                                <div class="bzz-card-placeholder"><img src="<?= edigit_h(edigit_product_image($related)) ?>" alt="<?= edigit_h((string) $related['name']) ?> chez E-Digit Shop" loading="lazy" decoding="async"></div>
                            </a>
                            <div class="product__item__text">
                                <h3><a href="<?= edigit_h(edigit_product_public_url($related)) ?>"><?= edigit_h((string) $related['name']) ?></a></h3>
                                <p class="bzz-product-short"><?= edigit_h(trim((string) ($related['short'] ?? '')) ?: 'Découvrez ce produit chez E-Digit Shop.') ?></p>
                                <div class="product__price"><?= edigit_h(edigit_product_price_label($related)) ?></div>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
            <?php endif; ?>
        </div>
    </section>

    <footer class="footer"></footer>

    <div class="search-model">
        <div class="h-100 d-flex align-items-center justify-content-center">
            <div class="search-close-switch">+</div>
            <form class="search-model-form"><input type="text" id="search-input" placeholder="Rechercher un produit..."></form>
        </div>
    </div>

    <script src="<?= edigit_h(edigit_asset('js/jquery-3.7.1.min.js')) ?>"></script>
    <script src="<?= edigit_h(edigit_asset('js/bootstrap-4.6.2.bundle.min.js')) ?>"></script>
    <script src="<?= edigit_h(edigit_asset('js/jquery.magnific-popup-1.2.0.min.js')) ?>"></script>
    <script src="<?= edigit_h(edigit_asset('js/jquery-ui-1.14.2.min.js')) ?>"></script>
    <script src="<?= edigit_h(edigit_asset('js/mixitup.min.js')) ?>"></script>
    <script src="<?= edigit_h(edigit_asset('js/jquery.countdown.min.js')) ?>"></script>
    <script src="<?= edigit_h(edigit_asset('js/jquery.slicknav.js')) ?>"></script>
    <script src="<?= edigit_h(edigit_asset('js/owl.carousel.min.js')) ?>"></script>
    <script src="<?= edigit_h(edigit_asset('js/jquery.nicescroll.min.js')) ?>"></script>
    <script src="<?= edigit_h(edigit_asset('js/bzzworld-products.js?v=20261108-world1')) ?>"></script>
    <script src="<?= edigit_h(edigit_asset('js/edigit-api.js?v=20260928-security1')) ?>"></script>
    <script src="<?= edigit_h(edigit_asset('js/bzzworld-store.js?v=20261108-world1')) ?>"></script>
    <script src="<?= edigit_h(edigit_asset('js/main.js?v=20260928-security1')) ?>"></script>
    <script src="js/site-motion.js?v=20260928-security1" defer></script>
</body>

</html>
