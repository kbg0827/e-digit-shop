@php
    $trainingProducts = array_values(array_filter(app(\App\Services\CatalogService::class)->products(), static fn (array $item): bool => ($item['category'] ?? '') === 'formations' && !\App\Support\Seo::isDigitalGuide($item)));
@endphp
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0"><meta http-equiv="X-UA-Compatible" content="ie=edge">
    <?php \App\Support\Seo::render([
        'title' => 'Formations digitales à Kinshasa : prix | E-Digit Shop',
        'description' => 'Formations à Kinshasa : vente en ligne, communication digitale et produits BZZWORLD. Consultez les tarifs et demandez le programme avant inscription.',
        'keywords' => 'formations digitales RDC, formation vente en ligne Kinshasa, formation Bzzworld, formation business RDC, E-Digit Shop',
        'path' => 'formations',
        'structuredData' => [
            \App\Support\Seo::breadcrumb(['Accueil' => '/', 'Formations' => 'formations']),
            ['@context' => 'https://schema.org', '@type' => 'CollectionPage', 'name' => 'Formations E-Digit Shop', 'url' => \App\Support\Seo::url('formations')],
        ],
    ]); ?>
    <link rel="stylesheet" href="css/fonts-local.css?v=20260928-security1">
    <link rel="stylesheet" href="css/bootstrap-4.6.2.min.css" type="text/css"><link rel="stylesheet" href="css/font-awesome.min.css" type="text/css"><link rel="stylesheet" href="css/elegant-icons.css" type="text/css"><link rel="stylesheet" href="css/slicknav.min.css" type="text/css"><link rel="stylesheet" href="css/style.css?v=20261107-promotions2" type="text/css">
    <link rel="stylesheet" href="css/site-motion.css?v=20260924-motion1" type="text/css">
</head>
<body class="legal-page">
    <div id="preloder"><div class="loader"></div></div><div class="offcanvas-menu-overlay"></div><div class="offcanvas-menu-wrapper"><div class="offcanvas__close">+</div><ul class="offcanvas__widget"></ul><div class="offcanvas__logo"><a href="./">E-Digit Shop</a></div><div id="mobile-menu-wrap"></div><div class="offcanvas__auth"></div></div>
    <header class="header"><div class="container-fluid"><div class="row"><div class="col-xl-3 col-lg-2"><div class="header__logo"><a href="./"><img src="img/logo.png" alt="E-Digit Shop"></a></div></div><div class="col-xl-6 col-lg-7"><nav class="header__menu"><ul><li><a href="./">Accueil</a></li><li><a href="./boutique">Boutique</a></li><li class="active"><a href="./consultation">Formation &amp; Consultation</a></li><li><a href="./a-propos">À propos</a></li><li><a href="./contact">Contact</a></li></ul></nav></div><div class="col-lg-3"><div class="header__right"><div class="header__right__auth"></div><ul class="header__right__widget"></ul></div></div></div><div class="canvas__open"><i class="fa fa-bars"></i></div></div></header>
    <div class="breadcrumb-option"><div class="container"><div class="breadcrumb__links"><a href="./"><i class="fa fa-home"></i> Accueil</a><span>Formations</span></div></div></div>
    <main><section class="legal-hero"><div class="container"><span class="consultation-kicker">Formations digitales</span><h1>Formations digitales à Kinshasa</h1><p>Développez vos compétences en vente en ligne, communication digitale et présentation des produits BZZWORLD. Consultez les tarifs du catalogue, puis demandez les dates et modalités de participation en RDC.</p></div></section>
    <section class="legal-content spad"><div class="container"><div class="row">
        @forelse($trainingProducts as $catalogProduct)
            @include('partials.catalog-card', ['catalogProduct' => $catalogProduct, 'columnClass' => 'col-lg-4 col-md-6'])
        @empty
            <div class="col-12"><p>Les prochaines formations seront annoncées ici. Contactez-nous pour connaître les disponibilités.</p></div>
        @endforelse
        <div class="col-lg-12"><article class="legal-card"><h2>Création de contenu, photo, vidéo et community management</h2><p>Pour approfondir la création de contenu, la prise de vue, le montage vidéo et la gestion des réseaux sociaux, consultez nos <a href="./livres-ebooks">ebooks et guides pratiques</a>. Chaque fiche précise le support proposé et son prix. Demandez-nous les possibilités d’accompagnement correspondant à votre projet.</p></article></div>
        <div class="col-lg-12"><article class="legal-card"><h2>Avant votre inscription</h2><p>Demandez le programme, le tarif total, les dates, le format et les conditions de report ou d’annulation. Une formation ne garantit ni emploi, ni titre reconnu, ni résultat financier. Consultez les <a href="./conditions-vente">conditions de vente</a>.</p></article></div>
    </div></div></section></main>
    <footer class="footer"></footer><script src="js/jquery-3.7.1.min.js"></script><script src="js/bootstrap-4.6.2.bundle.min.js"></script><script src="js/jquery.slicknav.js"></script><script src="js/bzzworld-products.js?v=20261107-promotions2"></script><script src="js/edigit-api.js?v=20260929-laravel1"></script><script src="js/bzzworld-store.js?v=20261107-promotions2"></script><script src="js/main.js?v=20260928-security1"></script>
    <script src="js/site-motion.js?v=20260928-security1" defer></script>
</body>
</html>
