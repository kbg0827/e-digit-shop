@php
    $ebookProducts = array_values(array_filter(app(\App\Services\CatalogService::class)->products(), static fn (array $item): bool => \App\Support\Seo::isDigitalGuide($item)));
@endphp
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0"><meta http-equiv="X-UA-Compatible" content="ie=edge">
    <?php \App\Support\Seo::render([
        'title' => 'Ebooks création de contenu et vente en ligne | E-Digit Shop RDC',
        'description' => 'Ebooks et guides pratiques en RDC : création de contenu, photo, montage vidéo, community management et e-commerce. Consultez chaque description et son prix.',
        'keywords' => 'ebooks créateur de contenu RDC, formation réseaux sociaux, community management, guide e-commerce, E-Digit Shop',
        'path' => 'livres-ebooks',
        'structuredData' => [
            \App\Support\Seo::breadcrumb(['Accueil' => '/', 'Livres et eBooks' => 'livres-ebooks']),
            ['@context' => 'https://schema.org', '@type' => 'CollectionPage', 'name' => 'Ebooks et guides pratiques E-Digit Shop', 'url' => \App\Support\Seo::url('livres-ebooks')],
        ],
    ]); ?>
    <link rel="stylesheet" href="css/fonts-local.css?v=20260928-security1">
    <link rel="stylesheet" href="css/bootstrap-4.6.2.min.css" type="text/css"><link rel="stylesheet" href="css/font-awesome.min.css" type="text/css"><link rel="stylesheet" href="css/elegant-icons.css" type="text/css"><link rel="stylesheet" href="css/slicknav.min.css" type="text/css"><link rel="stylesheet" href="css/style.css?v=20261107-promotions2" type="text/css">
    <link rel="stylesheet" href="css/site-motion.css?v=20260924-motion1" type="text/css">
</head>
<body class="legal-page ebook-page">
    <div id="preloder"><div class="loader"></div></div><div class="offcanvas-menu-overlay"></div><div class="offcanvas-menu-wrapper"><div class="offcanvas__close">+</div><ul class="offcanvas__widget"></ul><div class="offcanvas__logo"><a href="./">E-Digit Shop</a></div><div id="mobile-menu-wrap"></div><div class="offcanvas__auth"></div></div>
    <header class="header"><div class="container-fluid"><div class="row"><div class="col-xl-3 col-lg-2"><div class="header__logo"><a href="./"><img src="img/logo.png" alt="E-Digit Shop"></a></div></div><div class="col-xl-6 col-lg-7"><nav class="header__menu"><ul><li><a href="./">Accueil</a></li><li><a href="./boutique">Boutique</a></li><li class="active"><a href="./consultation">Formation &amp; Consultation</a></li><li><a href="./a-propos">À propos</a></li><li><a href="./contact">Contact</a></li></ul></nav></div><div class="col-lg-3"><div class="header__right"><div class="header__right__auth"></div><ul class="header__right__widget"></ul></div></div></div><div class="canvas__open"><i class="fa fa-bars"></i></div></div></header>
    <div class="breadcrumb-option"><div class="container"><div class="breadcrumb__links"><a href="./"><i class="fa fa-home"></i> Accueil</a><span>Livres et eBooks</span></div></div></div>
    <main>
        <section class="legal-hero ebook-hero">
            <div class="container">
                <span class="consultation-kicker">Collection numérique E-Digit</span>
                <h1>Ebooks pour créer du contenu et vendre en ligne en RDC</h1>
                <p>Des guides pratiques pour les créateurs de contenu, community managers et entrepreneurs à Kinshasa et en RDC. Consultez le résumé, la description complète et le prix de chaque ebook.</p>
                <div class="ebook-hero-meta" aria-label="Informations sur la collection">
                    <span><i class="fa fa-book"></i> {{ count($ebookProducts) }} guides au catalogue</span>
                    <span><i class="fa fa-file-pdf-o"></i> Format numérique</span>
                    <strong><i class="fa fa-tag"></i> Prix par guide</strong>
                </div>
            </div>
        </section>
        <section class="bzz-ebook-catalog spad" aria-labelledby="ebook-catalog-title">
            <div class="container">
                <div class="bzz-section-heading bzz-section-heading--center">
                    <span>Guides pratiques illustrés</span>
                    <h2 id="ebook-catalog-title">Choisissez votre ebook</h2>
                    <p id="bzz-ebook-count">{{ count($ebookProducts) }} guides au catalogue · prix indiqués sur chaque fiche</p>
                </div>
                <div class="row bzz-ebook-grid" id="bzz-ebook-grid" data-server-ebooks aria-live="polite">
                    @forelse($ebookProducts as $catalogProduct)
                        @include('partials.catalog-card', ['catalogProduct' => $catalogProduct, 'columnClass' => 'col-lg-4 col-md-6 col-sm-12'])
                    @empty
                        <div class="col-12"><p>Aucun guide disponible actuellement.</p></div>
                    @endforelse
                </div>
                <div class="ebook-delivery-note">
                    <i class="fa fa-download" aria-hidden="true"></i>
                    <div><strong>Livraison numérique après validation</strong><p>Ajoutez les ebooks au panier. E-Digit Shop confirme ensuite le paiement et le mode de remise des fichiers.</p></div>
                </div>
            </div>
        </section>
    </main>
    <footer class="footer"></footer><script src="js/jquery-3.7.1.min.js"></script><script src="js/bootstrap-4.6.2.bundle.min.js"></script><script src="js/jquery.slicknav.js"></script><script src="js/bzzworld-products.js?v=20261107-promotions2"></script><script src="js/edigit-api.js?v=20260929-laravel1"></script><script src="js/bzzworld-store.js?v=20261107-promotions2"></script><script src="js/main.js?v=20260928-security1"></script>
    <script src="js/site-motion.js?v=20260928-security1" defer></script>
</body>
</html>
