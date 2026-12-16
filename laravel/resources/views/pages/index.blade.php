@php
    $heroCutouts = [
        'angel-moon' => ['name' => 'angel-moon', 'width' => 1254, 'height' => 1254],
        'alphameta' => ['name' => 'alpha-meta', 'width' => 1254, 'height' => 1254],
        'zenbru' => ['name' => 'cafe-zenbru', 'width' => 1086, 'height' => 1448],
        'ezeno' => ['name' => 'dentifrice-ezeno', 'width' => 1023, 'height' => 1537],
    ];
    $heroProduct = null;
    foreach ($heroCutouts as $heroId => $cutout) {
        $heroProduct = collect($products ?? [])->firstWhere('id', $heroId);
        if ($heroProduct) {
            break;
        }
    }
    $heroCutout = $heroProduct ? $heroCutouts[$heroProduct['id']] : null;
@endphp
<!DOCTYPE html>
<html lang="fr">

<head>
    <meta charset="UTF-8">
    <meta name="msvalidate.01" content="8F073072D5EABBF3545024D575D2FBEC">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta http-equiv="X-UA-Compatible" content="ie=edge">
    <?php \App\Support\Seo::render([
        'title' => 'E-Digit Shop | Produits BZZWORLD, formations et programmes bien-être',
        'description' => 'Découvrez les produits BZZWORLD, nos formations digitales, ebooks et programmes bien-être. Consultez les fiches et choisissez les tarifs correspondant à votre pays.',
        'keywords' => 'E-Digit Shop, boutique en ligne, produits bien-être, programmes bien-être, formations digitales, eBooks, consultation, Bzzworld, achat en ligne',
        'path' => '/',
        'ogTitle' => 'E-Digit Shop | Boutique en ligne et services',
        'ogDescription' => 'Produits bien-être, programmes bien-être, formations digitales, consultations, eBooks et solutions pour vendre en ligne.',
        'structuredData' => [[
            '@context' => 'https://schema.org',
            '@type' => 'OnlineStore',
            '@id' => \App\Support\Seo::url('/').'#store',
            'name' => 'E-Digit shop',
            'url' => \App\Support\Seo::url('/'),
            'image' => \App\Support\Seo::url('img/brand/e-digit-brand-hero.png'),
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
    <link rel="stylesheet" href="css/style.css?v=20261216-wellness1" type="text/css">
    <link rel="stylesheet" href="css/ehouse-project.css?v=20261208-ehouse1" type="text/css">
    <link rel="stylesheet" href="css/site-motion.css?v=20260929-video2" type="text/css">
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
            <li><a href="./boutique"><span class="icon_heart_alt"></span>
                <div class="tip">0</div>
            </a></li>
            <li><a href="./boutique"><span class="icon_bag_alt"></span>
                <div class="tip">0</div>
            </a></li>
        </ul>
        <div class="offcanvas__logo">
            <a href="./"><img src="img/logo.png" alt=""></a>
        </div>
        <div id="mobile-menu-wrap"></div>
        <div class="offcanvas__auth">
                            <a href="./account.php">Compte</a>
                            <a href="./consultation">Consultation</a>
        </div>
    </div>
    <!-- Offcanvas Menu End -->

    <!-- Header Section Begin -->
    <header class="header">
        <div class="container-fluid">
            <div class="row">
                <div class="col-xl-3 col-lg-2">
                    <div class="header__logo">
                        <a href="./"><img src="img/logo.png" alt=""></a>
                    </div>
                </div>
                <div class="col-xl-6 col-lg-7">
                    <nav class="header__menu">
                        <ul>
                            <li class="active"><a href="./">Accueil</a></li>
                            <li><a href="./boutique">Boutique</a></li>
                            <li><a href="./consultation">Consultation</a></li>
                            <li><a href="./account.php">Compte</a></li>
                            <li><a href="./contact">Contact</a></li>
                        </ul>
                    </nav>
                </div>
                <div class="col-lg-3">
                    <div class="header__right">
                        <div class="header__right__auth">
                            <a href="./account.php">Compte</a>
                            <a href="./consultation">Consultation</a>
                        </div>
                        <ul class="header__right__widget">
                            <li><span class="icon_search search-switch"></span></li>
                            <li><a href="./boutique"><span class="icon_heart_alt"></span>
                                <div class="tip">0</div>
                            </a></li>
                            <li><a href="./boutique"><span class="icon_bag_alt"></span>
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
    <div class="home-intro"><h1>Produits BZZWORLD, formations et ebooks</h1></div>
    <section class="categories home-hero" aria-label="Découvrir E-Digit Shop">
        <div class="container-fluid">
            <div class="row bzz-hero-grid">
                <div class="col-lg-5">
                    <div class="bzz-hero-copy">
                        <span class="ed-hero-eyebrow">Boutique en ligne · Tarifs selon le pays</span>
                        <h2>{{ $heroProduct['name'] ?? 'E-Digit Shop' }}</h2>
                        <p class="ed-hero-description">Produits BZZWORLD, beauté et bien-être : consultez les fiches, choisissez votre tarif et échangez avec notre équipe.</p>
                        <a class="ed-hero-details" href="./boutique">Explorer la boutique <span aria-hidden="true">↗</span></a>
                    </div>
                </div>
                <div class="col-lg-7">
                    <div class="bzz-hero-stage">
                        <span class="ed-hero-disc" aria-hidden="true"></span>
                        <span class="ed-hero-orbit" aria-hidden="true"></span>
                        <a class="ed-hero-main" href="./boutique" aria-label="Découvrir E-Digit Shop">
                            @if($heroCutout)
                                <img src="img/products/hero-cutouts/{{ $heroCutout['name'] }}-480.webp" srcset="img/products/hero-cutouts/{{ $heroCutout['name'] }}-480.webp 480w, img/products/hero-cutouts/{{ $heroCutout['name'] }}-800.webp 800w" sizes="(max-width: 767px) 78vw, (max-width: 991px) 55vw, 480px" width="{{ $heroCutout['width'] }}" height="{{ $heroCutout['height'] }}" alt="{{ $heroProduct['name'] }} chez E-Digit Shop" loading="eager" fetchpriority="high" decoding="async">
                            @else
                                <img src="img/brand/e-digit-brand-hero.png" width="800" height="800" alt="E-Digit Shop" fetchpriority="high">
                            @endif
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <section class="home-editorial" aria-labelledby="home-editorial-title">
        <div class="container">
            <div class="home-editorial__panel">
                <div class="home-editorial__copy">
                    <span class="home-section-head__eyebrow">Un choix simple et éclairé</span>
                    <h2 id="home-editorial-title">Trouvez ce qui vous fait <em>avancer.</em></h2>
                    <p>Retrouvez nos produits BZZWORLD, nos formations digitales et nos ebooks de création de contenu. Consultez les tarifs selon votre pays et confirmez votre commande avec notre équipe.</p>
                    <a href="./boutique">Découvrir la boutique <span aria-hidden="true">↗</span></a>                    <p><a href="./formations">Formations digitales</a> · <a href="./livres-ebooks">Ebooks création de contenu</a> · <a href="./consultations">Conseils beauté et bien-être</a> · <a href="./programme-bien-etre">Programme Bien-être</a></p>
                </div>
                <div class="home-editorial__visual"><img src="img/brand/e-digit-brand-hero.png" width="800" height="800" alt="E-Digit Shop" loading="lazy"></div>
            </div>
        </div>
    </section>

    <section class="product spad" id="selection">
        <div class="container">
            <div class="row home-products-head"><div class="col-12">
                <div class="section-title"><span class="home-section-head__eyebrow">À découvrir</span><h2>Nos produits favoris</h2><p>Quatre idées pour commencer. Filtrez la sélection ou explorez le catalogue complet.</p></div>
                <ul class="filter__controls" aria-label="Filtrer les produits"></ul>
            </div></div>
            <nav aria-label="Catégories de la boutique" class="home-categories-links">
                @foreach(($categories ?? []) as $category)
                    <a href="{{ \App\Support\Seo::url('categorie/'.$category['id']) }}">{{ $category['label'] }}</a>
                @endforeach
            </nav>
            <div class="row property__gallery" aria-live="polite">
                @forelse(array_slice($products ?? [], 0, 4) as $featured)
                    <div class="col-lg-3 col-md-4 col-sm-6">
                        <article class="product__item bzz-product-card">
                            <a class="product__item__pic bzz-product-media" href="{{ \App\Support\Seo::productUrl($featured) }}">
                                <div class="bzz-card-placeholder"><img src="{{ \App\Support\Seo::productImage($featured) }}" alt="{{ $featured['name'] }}" loading="lazy" decoding="async"></div>
                            </a>
                            <div class="product__item__text">
                                <h3><a href="{{ \App\Support\Seo::productUrl($featured) }}">{{ $featured['name'] }}</a></h3>
                                <p class="bzz-product-short">{{ $featured['short'] ?? '' }}</p>
                                <div class="product__price">{{ \App\Support\Seo::productPriceLabel($featured) }}</div>
                            </div>
                        </article>
                    </div>
                @empty
                    <div class="col-12"><p>Découvrez les produits dans <a href="{{ \App\Support\Seo::url('boutique') }}">la boutique</a>.</p></div>
                @endforelse
            </div>
            <p class="home-bv-note">BV signifie « Business Volume » : c’est une unité commerciale du réseau, pas une devise ni une garantie de revenu. <a href="./conditions-vente">En savoir plus</a>.</p>
            <div class="home-products-more"><a href="./boutique">Explorer tous les produits <span aria-hidden="true">↗</span></a></div>
        </div>
    </section>

    @include('partials.ehouse-project')

</main>

<!-- Footer Section Begin -->
<footer class="footer">
    <div class="container home-footer-fallback">
        <p>E-Digit Shop · Kinshasa, RDC</p>
        <p><a href="./boutique">Boutique</a> · <a href="./contact">Contact</a> · <a href="./confidentialite">Confidentialité</a></p>
        <nav aria-label="Services et informations"><a href="./formations">Formations</a> · <a href="./consultations">Consultations</a> · <a href="./livres-ebooks">Livres et ebooks</a> · <a href="./programme-bien-etre">Programme Bien-être</a> · <a href="./conditions-utilisation">Conditions d’utilisation</a></nav>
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
<script src="js/edigit-api.js?v=20260929-laravel1"></script>
<script src="js/bzzworld-store.js?v=20261216-wellness1"></script>
<script src="js/main.js?v=20260928-security1"></script>
    <script src="js/site-motion.js?v=20260929-video2" defer></script>
</body>

</html>
