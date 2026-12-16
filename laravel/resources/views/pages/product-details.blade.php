<?php
$productName = (string) $product['name'];
$productUrl = \App\Support\Seo::productUrl($product);
$hasProductImage = trim((string) ($product['image'] ?? '')) !== '';
$productImage = \App\Support\Seo::productImage($product);
$productImageUrl = str_starts_with($productImage, 'https://') ? $productImage : \App\Support\Seo::url($productImage);
$productImagePath = preg_replace('#^\./#', '', $productImage) ?? $productImage;
$optimizedImageBase = preg_replace('#^img/products/(.+)\.jpe?g$#i', 'img/products/optimized/$1', $productImagePath);
$hasOptimizedImage = $optimizedImageBase !== $productImagePath
    && is_file(public_path($optimizedImageBase.'-320.webp'))
    && is_file(public_path($optimizedImageBase.'-640.webp'))
    && is_file(public_path($optimizedImageBase.'-960.webp'));
$displayImage = $hasOptimizedImage ? $optimizedImageBase.'-640.webp' : $productImage;
$requestBaseHref = \App\Support\Seo::url('/');
$description = trim((string) ($product['description'] ?? ''));
$short = trim((string) ($product['short'] ?? ''));
$stock = trim((string) ($product['stock'] ?? ''));
$quantity = is_numeric($product['quantity'] ?? null) ? (int) $product['quantity'] : null;
$stockLabel = $quantity === 0 ? 'Rupture de stock' : ($quantity !== null ? $quantity.' en stock' : $stock);
$categoryId = (string) ($product['category'] ?? '');
$catalogCategories = is_array($categories ?? null) ? $categories : [];
$categoryMatch = collect($catalogCategories)->firstWhere('id', $categoryId);
$category = trim((string) ($categoryMatch['label'] ?? $categoryId));
$categoryPath = 'categorie/'.rawurlencode($categoryId);
$highlights = array_values(array_filter(array_map('trim', array_map('strval', $product['highlights'] ?? []))));
$rdcPrice = $product['prices']['rdc'] ?? $product['price'] ?? null;
$hasNumericPrice = is_numeric($rdcPrice);
$rdcMarket = collect(is_array($markets ?? null) ? $markets : [])->firstWhere('id', 'rdc');
$rdcCurrency = strtoupper(trim((string) ($rdcMarket['currency'] ?? '')));
$rdcCurrencyLabel = trim((string) ($rdcMarket['currencyLabel'] ?? $rdcCurrency));
$priceLabel = $hasNumericPrice && $rdcCurrencyLabel !== ''
    ? number_format((float) $rdcPrice, fmod((float) $rdcPrice, 1) === 0.0 ? 0 : 2, ',', ' ').' '.$rdcCurrencyLabel
    : \App\Support\Seo::productPriceLabel($product);
$productPath = ltrim((string) parse_url($productUrl, PHP_URL_PATH), '/');
$breadcrumb = ['Accueil' => '/', 'Boutique' => 'boutique'];
if ($categoryId !== '') {
    $breadcrumb[$category] = $categoryPath;
}
$breadcrumb[$productName] = $productPath;
$related = array_slice(array_values(array_filter($products, static fn (array $item): bool => (string) ($item['id'] ?? '') !== (string) $product['id']
    && (string) ($item['category'] ?? '') === $categoryId)), 0, 4);
$searchNames = \App\Support\Seo::productSearchNames($product);
$isDigitalGuide = \App\Support\Seo::isDigitalGuide($product);
$isTraining = $categoryId === 'formations' && ! $isDigitalGuide;
$seoDescription = \Illuminate\Support\Str::limit($productName.' : '.($short ?: $description).' Fiche, caractéristiques et tarifs selon le pays sur E-Digit Shop.', 165, '…');
$whatsappAdviceMessage = implode("\n", [
    'Bonjour E-Digit Shop,',
    'J aimerais avoir un conseil avant de commander ce produit.',
    '',
    'Produit: '.$productName,
    'Prix: '.$priceLabel,
    'Categorie: '.$category,
    'Lien: '.$productUrl,
]);
$whatsappAdviceUrl = 'https://wa.me/243991768556?text='.rawurlencode($whatsappAdviceMessage);

$productSchema = [
    '@context' => 'https://schema.org',
    '@type' => 'Product',
    '@id' => $productUrl.'#product',
    'name' => $productName,
    'url' => $productUrl,
    'sku' => (string) $product['id'],
];
if ($searchNames) {
    $productSchema['alternateName'] = $searchNames;
}
if ($hasProductImage) {
    $productSchema['image'] = [$productImageUrl];
}
if ($description !== '' || $short !== '') {
    $productSchema['description'] = $description !== '' ? $description : $short;
}
if (trim((string) ($product['brand'] ?? '')) !== '') {
    $productSchema['brand'] = ['@type' => 'Brand', 'name' => trim((string) $product['brand'])];
}
if ($hasNumericPrice && preg_match('/^[A-Z]{3}$/D', $rdcCurrency)) {
    $productSchema['offers'] = [
        '@type' => 'Offer',
        'url' => $productUrl,
        'priceCurrency' => $rdcCurrency,
        'eligibleRegion' => 'CD',
        'price' => (string) (float) $rdcPrice,
        'seller' => ['@id' => \App\Support\Seo::url('/').'#organization'],
    ];
    if ($quantity !== null) {
        $productSchema['offers']['availability'] = $quantity > 0
            ? 'https://schema.org/InStock'
            : 'https://schema.org/OutOfStock';
    }
}
?>
<!DOCTYPE html>
<html lang="fr">

<head>
    <meta charset="UTF-8">
    <base href="<?= e($requestBaseHref) ?>">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta http-equiv="X-UA-Compatible" content="ie=edge">
    <?php \App\Support\Seo::render([
        'title' => $productName.' : caractéristiques et prix | E-Digit Shop',
        'description' => $seoDescription,
        'canonical' => $productUrl,
        'type' => 'product',
        'image' => $productImageUrl,
        'structuredData' => [
            \App\Support\Seo::breadcrumb($breadcrumb),
            $productSchema,
        ],
    ], true); ?>

    <link rel="stylesheet" href="css/fonts-local.css?v=20260928-security1">
    <link rel="stylesheet" href="<?= e(\App\Support\Seo::asset('css/bootstrap-4.6.2.min.css')) ?>" type="text/css">
    <link rel="stylesheet" href="<?= e(\App\Support\Seo::asset('css/font-awesome.min.css')) ?>" type="text/css">
    <link rel="stylesheet" href="<?= e(\App\Support\Seo::asset('css/elegant-icons.css')) ?>" type="text/css">
    <link rel="stylesheet" href="<?= e(\App\Support\Seo::asset('css/jquery-ui-1.14.2.min.css')) ?>" type="text/css">
    <link rel="stylesheet" href="<?= e(\App\Support\Seo::asset('css/magnific-popup-1.2.0.css')) ?>" type="text/css">
    <link rel="stylesheet" href="<?= e(\App\Support\Seo::asset('css/owl.carousel.min.css')) ?>" type="text/css">
    <link rel="stylesheet" href="<?= e(\App\Support\Seo::asset('css/slicknav.min.css')) ?>" type="text/css">
    <link rel="stylesheet" href="<?= e(\App\Support\Seo::asset('css/style.css?v=20261216-wellness1')) ?>" type="text/css">
    <link rel="stylesheet" href="css/site-motion.css?v=20260924-motion1" type="text/css">
</head>

<body>
    <div id="preloder"><div class="loader"></div></div>

    <div class="offcanvas-menu-overlay"></div>
    <div class="offcanvas-menu-wrapper">
        <div class="offcanvas__close">+</div>
        <ul class="offcanvas__widget"></ul>
        <div class="offcanvas__logo"><a href="./"><img src="img/logo.png" alt="E-Digit Shop"></a></div>
        <div id="mobile-menu-wrap"></div>
        <div class="offcanvas__auth"></div>
    </div>

    <header class="header">
        <div class="container-fluid">
            <div class="row">
                <div class="col-xl-3 col-lg-2"><div class="header__logo"><a href="./"><img src="img/logo.png" alt="E-Digit Shop"></a></div></div>
                <div class="col-xl-6 col-lg-7"><nav class="header__menu"><ul><li><a href="./">Accueil</a></li><li class="active"><a href="./boutique">Boutique</a></li><li><a href="./consultation">Formation &amp; Consultation</a></li><li><a href="./a-propos">À propos</a></li><li><a href="./contact">Contact</a></li></ul></nav></div>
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
                        <a href="./"><i class="fa fa-home"></i> Accueil</a>
                        <a href="<?= e(\App\Support\Seo::url('boutique')) ?>">Boutique</a>
                        <?php if ($categoryId !== '') { ?><a href="<?= e(\App\Support\Seo::url($categoryPath)) ?>"><?= e($category) ?></a><?php } ?>
                        <span><?= e($productName) ?></span>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <section class="product-details spad" data-server-product="<?= e((string) $product['id']) ?>">
        <div class="container">
            <div class="row bzz-detail-shell">
                <div class="col-lg-6">
                    <div class="bzz-detail-media">
                        <img src="<?= e($displayImage) ?>"
                            <?php if ($hasOptimizedImage) { ?>srcset="<?= e($optimizedImageBase) ?>-320.webp 320w, <?= e($optimizedImageBase) ?>-640.webp 640w, <?= e($optimizedImageBase) ?>-960.webp 960w" sizes="(max-width: 991px) 90vw, 45vw" width="640" height="640"<?php } ?>
                            alt="<?= e($hasProductImage ? $productName : 'Logo E-Digit Shop') ?>" loading="eager" fetchpriority="high" decoding="async">
                    </div>
                </div>
                <div class="col-lg-6">
                    <div class="product__details__text bzz-detail-text">
                        <?php if ($categoryId !== '') { ?><a class="bzz-detail-kicker" href="<?= e(\App\Support\Seo::url($categoryPath)) ?>"><?= e($category) ?></a><?php } ?>
                        <h1><?= e($productName) ?></h1>
                        <?php if ($short !== '') { ?><p><?= e($short) ?></p><?php } ?>
                        <div class="product__details__price"><?= e($priceLabel) ?><?php if (! empty($product['bv'])) { ?><span class="bzz-bv"><?= e((string) $product['bv']) ?> BV</span><?php } ?></div>
                        <div class="product__details__button">
                            <div class="quantity"><span>Quantité :</span><div class="bzz-qty"><button type="button" data-detail-dec>-</button><input id="bzz-detail-qty" type="text" value="1"><button type="button" data-detail-inc>+</button></div></div>
                            <a class="cart-btn bzz-detail-whatsapp" href="./checkout.php" data-order-product="<?= e((string) $product['id']) ?>"><i class="fa fa-whatsapp"></i> Commander sur WhatsApp</a>
                            <button type="button" class="cart-btn" data-add-to-cart="<?= e((string) $product['id']) ?>" data-quantity-input="#bzz-detail-qty"><span class="icon_bag_alt"></span> Ajouter au panier</button>
                            <a class="cart-btn bzz-detail-advice" href="<?= e($whatsappAdviceUrl) ?>" target="_blank" rel="noopener"><i class="fa fa-comments-o"></i> Demander conseil</a>
                        </div>
                        <div class="product__details__widget bzz-detail-widget">
                            <ul>
                                <?php if ($stockLabel !== '') { ?><li><span>Disponibilité :</span><p><?= e($stockLabel) ?></p></li><?php } ?>
                                <li><span>Commande :</span><p>Validation en ligne puis confirmation WhatsApp par E-Digit Shop.</p></li>
                                <li><span>Livraison :</span><p><a href="<?= e(\App\Support\Seo::url('livraison-retours')) ?>">Voir les modalités de livraison</a></p></li>
                            </ul>
                        </div>
                    </div>
                </div>
                <div class="col-lg-12">
                    <div class="product__details__tab bzz-detail-tabs">
                        <section>
                            <h2>Prix de référence de <?= e($productName) ?></h2>
                            <p><?= e($hasNumericPrice ? 'Le prix catalogue pour la RDC est de '.$priceLabel.'.' : 'Le tarif est à confirmer auprès de notre équipe : '.$priceLabel.'.') ?> Choisissez votre pays ou tarif pour consulter le montant correspondant. La disponibilité et les frais de livraison sont confirmés avant paiement.</p>
                            <?php if ($searchNames) { ?><p>Vous recherchez <?= e(implode(' ou ', $searchNames)) ?> ? Retrouvez sur cette fiche la référence <?= e($productName) ?> de notre catalogue.</p><?php } ?>
                        </section>
                        <section>
                            <h2><?= e($isTraining ? 'Inscription et modalités' : ($isDigitalGuide ? 'Commander ce guide numérique' : 'Commander '.$productName)) ?></h2>
                            <p><?= e($isTraining ? 'Demandez le programme détaillé, les dates, le format et le tarif total avant votre inscription. Les modalités de participation sont confirmées avec E-Digit Shop.' : ($isDigitalGuide ? 'Consultez la description du guide, ajoutez-le au panier puis confirmez votre commande. Le mode de remise du fichier est précisé après validation du paiement.' : 'Consultez la description et les précautions, puis ajoutez le produit au panier. Notre équipe confirme le stock, le prix total et les modalités de livraison selon votre pays de destination.')) ?></p>
                            <p><a href="<?= e(\App\Support\Seo::url('contact')) ?>">Contacter E-Digit Shop</a> · <a href="<?= e(\App\Support\Seo::url($isTraining ? 'formations' : ($isDigitalGuide ? 'livres-ebooks' : 'boutique'))) ?>">Voir les autres offres</a></p>
                        </section>
                    </div>
                </div>
                <?php if ($description !== '' || $highlights) { ?>
                    <div class="col-lg-12">
                        <div class="product__details__tab bzz-detail-tabs">
                            <?php if ($description !== '') { ?>
                                <section>
                                    <h2>Présentation de <?= e($productName) ?></h2>
                                    <p><?= e($description) ?></p>
                                </section>
                            <?php } ?>
                            <?php if ($highlights) { ?>
                                <section>
                                    <h2>Caractéristiques de <?= e($productName) ?></h2>
                                    <ul class="bzz-highlights">
                                        <?php foreach ($highlights as $highlight) { ?><li><?= e($highlight) ?></li><?php } ?>
                                    </ul>
                                </section>
                            <?php } ?>
                        </div>
                    </div>
                <?php } ?>
            </div>
            <?php if ($related) { ?>
                <div class="row bzz-related-row">
                    <div class="col-lg-12 text-center"><div class="related__title"><h2>Produits associés</h2></div></div>
                    @foreach($related as $catalogProduct)
                        @include('partials.catalog-card', ['catalogProduct' => $catalogProduct, 'columnClass' => 'col-lg-3 col-md-4 col-sm-6'])
                    @endforeach
                </div>
            <?php } ?>
        </div>
    </section>

    <footer class="footer"></footer>

    <div class="search-model">
        <div class="h-100 d-flex align-items-center justify-content-center">
            <div class="search-close-switch">+</div>
            <form class="search-model-form"><input type="text" id="search-input" placeholder="Rechercher un produit..."></form>
        </div>
    </div>

    <script src="<?= e(\App\Support\Seo::asset('js/jquery-3.7.1.min.js')) ?>"></script>
    <script src="<?= e(\App\Support\Seo::asset('js/bootstrap-4.6.2.bundle.min.js')) ?>"></script>
    <script src="<?= e(\App\Support\Seo::asset('js/jquery.magnific-popup-1.2.0.min.js')) ?>"></script>
    <script src="<?= e(\App\Support\Seo::asset('js/jquery-ui-1.14.2.min.js')) ?>"></script>
    <script src="<?= e(\App\Support\Seo::asset('js/mixitup.min.js')) ?>"></script>
    <script src="<?= e(\App\Support\Seo::asset('js/jquery.countdown.min.js')) ?>"></script>
    <script src="<?= e(\App\Support\Seo::asset('js/jquery.slicknav.js')) ?>"></script>
    <script src="<?= e(\App\Support\Seo::asset('js/owl.carousel.min.js')) ?>"></script>
    <script src="<?= e(\App\Support\Seo::asset('js/jquery.nicescroll.min.js')) ?>"></script>
    <script src="<?= e(\App\Support\Seo::asset('js/bzzworld-products.js?v=20261108-world1')) ?>"></script>
    <script src="<?= e(\App\Support\Seo::asset('js/edigit-api.js?v=20260929-laravel1')) ?>"></script>
    <script src="<?= e(\App\Support\Seo::asset('js/bzzworld-store.js?v=20261216-wellness1')) ?>"></script>
    <script src="<?= e(\App\Support\Seo::asset('js/main.js?v=20260928-security1')) ?>"></script>
    <script src="js/site-motion.js?v=20260928-security1" defer></script>
</body>

</html>
