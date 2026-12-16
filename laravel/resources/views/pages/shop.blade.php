<?php
$isCategoryPage = isset($category) && is_array($category);
$catalogProducts = is_array($products ?? null) ? $products : [];
$catalogCategories = is_array($categories ?? null) ? $categories : [];
$categoryId = $isCategoryPage ? (string) ($category['id'] ?? '') : '';
$categoryLabel = $isCategoryPage ? trim((string) ($category['label'] ?? $categoryId)) : '';
$catalogPath = $isCategoryPage ? 'categorie/'.rawurlencode($categoryId) : 'boutique';
$categoryCopy = \App\Support\Seo::categoryCopy($categoryId, $categoryLabel);
$catalogTitle = $isCategoryPage
    ? $categoryCopy['title'].' | E-Digit Shop'
    : 'Produits BZZWORLD : catalogue et prix | E-Digit Shop';
$catalogDescription = $isCategoryPage
    ? $categoryCopy['description']
    : 'Comparez les produits BZZWORLD, leurs caractéristiques, leurs prix et leur disponibilité selon le pays. Découvrez aussi nos formations et ebooks.';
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
    <?php \App\Support\Seo::render([
        'title' => $catalogTitle,
        'description' => $catalogDescription,
        'path' => $catalogPath,
        'robots' => request()->hasAny(['search', 'category', 'sort']) && ! $isCategoryPage ? 'noindex,follow' : 'index,follow',
        'structuredData' => [
            \App\Support\Seo::breadcrumb($catalogBreadcrumb),
            [
                '@context' => 'https://schema.org',
                '@type' => 'CollectionPage',
                'name' => $isCategoryPage ? $categoryLabel.' | E-Digit Shop' : 'Boutique en ligne E-Digit Shop',
                'url' => \App\Support\Seo::url($catalogPath),
                'description' => $catalogDescription,
                'isPartOf' => [
                    '@id' => \App\Support\Seo::url('/').'#website',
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
    <link rel="stylesheet" href="css/style.css?v=20261216-wellness1" type="text/css">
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
        <div class="container"><div class="row"><div class="col-lg-12"><div class="breadcrumb__links"><a href="{{ \App\Support\Seo::url('/') }}"><i class="fa fa-home"></i> Accueil</a>@if($isCategoryPage)<a href="{{ \App\Support\Seo::url('boutique') }}">Boutique</a><span>{{ $categoryLabel }}</span>@else<span>Boutique</span>@endif</div></div></div></div>
    </div>

    <section class="shop spad" {{ $isCategoryPage ? 'data-server-category' : 'data-server-catalog' }}>
        <div class="container">
            <div class="row">
                <div class="col-lg-3 col-md-3">
                    <aside class="shop__sidebar" aria-label="Filtres du catalogue">
                        <div class="sidebar__categories bzz-sidebar-panel bzz-shop-filter">
                            <div class="section-title"><h2>Catégories</h2></div>
                            <ul>
                                <li><a href="{{ \App\Support\Seo::url('boutique') }}" @unless($isCategoryPage) aria-current="page" @endunless>Tous les produits</a></li>
                                @foreach($catalogCategories as $catalogCategory)
                                    <li><a href="{{ \App\Support\Seo::url('categorie/' . rawurlencode((string) $catalogCategory['id'])) }}" @if($categoryId === (string) $catalogCategory['id']) aria-current="page" @endif>{{ $catalogCategory['label'] }}</a></li>
                                @endforeach
                            </ul>
                        </div>
                    </aside>
                </div>
                <div class="col-lg-9 col-md-9">
                    <div class="row">
                        <div class="col-lg-12">
                            <div class="bzz-shop-head">
                                <span class="bzz-kicker">{{ $isCategoryPage ? 'Catégorie E-Digit Shop' : 'Catalogue E-Digit Shop' }}</span>
                                <h1>{{ $isCategoryPage ? $categoryCopy['title'] : 'Produits BZZWORLD : catalogue et tarifs selon le pays' }}</h1>
                                <p>{{ $catalogDescription }}</p>
                            </div>
                        </div>
                        <div id="bzz-shop-products" class="bzz-shop-grid row col-lg-12">
                            @forelse($catalogProducts as $catalogProduct)
                                @include('partials.catalog-card', ['catalogProduct' => $catalogProduct, 'columnClass' => 'col-lg-4 col-md-6'])
                            @empty
                                <div class="col-lg-12"><div class="bzz-empty">Aucun produit disponible pour le moment.</div></div>
                            @endforelse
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
    <script src="js/bzzworld-products.js?v=20261108-world1"></script>
    <script src="js/edigit-api.js?v=20260929-laravel1"></script>
    <script src="js/bzzworld-store.js?v=20261216-wellness1"></script>
    <script src="js/main.js?v=20260928-security1"></script>
    <script src="js/site-motion.js?v=20260928-security1" defer></script>
</body>

</html>
