@php
    $trainingProducts = array_values(array_filter(app(\App\Services\CatalogService::class)->products(), static fn (array $item): bool => ($item['category'] ?? '') === 'formations' && !\App\Support\Seo::isDigitalGuide($item)));
@endphp
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0"><meta http-equiv="X-UA-Compatible" content="ie=edge">
    <?php \App\Support\Seo::render([
        'title' => 'Formations digitales : programmes et prix | E-Digit Shop',
        'description' => 'Formations en vente en ligne, communication digitale et produits BZZWORLD. Découvrez les programmes, tarifs et modalités de participation.',
        'keywords' => 'formations digitales, formation vente en ligne, formation Bzzworld, formation business, E-Digit Shop',
        'path' => 'formations',
        'structuredData' => [
            \App\Support\Seo::breadcrumb(['Accueil' => '/', 'Formations' => 'formations']),
            ['@context' => 'https://schema.org', '@type' => 'CollectionPage', 'name' => 'Formations E-Digit Shop', 'url' => \App\Support\Seo::url('formations')],
        ],
    ]); ?>
    <link rel="stylesheet" href="css/fonts-local.css?v=20260928-security1">
    <link rel="stylesheet" href="css/bootstrap-4.6.2.min.css" type="text/css"><link rel="stylesheet" href="css/font-awesome.min.css" type="text/css">
    @include('partials.store-styles')
</head>
<body class="legal-page">
    <div id="preloder"><div class="loader"></div></div>
    @include('partials.store-header')
    <div class="breadcrumb-option"><div class="container"><div class="breadcrumb__links"><a href="./"><i class="fa fa-home"></i> Accueil</a><span>Formations</span></div></div></div>
    <main><section class="legal-hero"><div class="container"><span class="consultation-kicker">Formations digitales</span><h1>Formations digitales : programmes et tarifs</h1><p>Développez vos compétences en vente en ligne, communication digitale et présentation des produits BZZWORLD. Consultez les tarifs du catalogue, puis demandez les dates, le format et les modalités de participation.</p></div></section>
    <section class="legal-content spad"><div class="container"><div class="row">
        @forelse($trainingProducts as $catalogProduct)
            @include('partials.catalog-card', ['catalogProduct' => $catalogProduct, 'columnClass' => 'col-lg-4 col-md-6'])
        @empty
            <div class="col-12"><p>Les prochaines formations seront annoncées ici. Contactez-nous pour connaître les disponibilités.</p></div>
        @endforelse
        <div class="col-lg-12"><article class="legal-card"><h2>Création de contenu, photo, vidéo et community management</h2><p>Pour approfondir la création de contenu, la prise de vue, le montage vidéo et la gestion des réseaux sociaux, consultez nos <a href="./livres-ebooks">ebooks et guides pratiques</a>. Chaque fiche précise le support proposé et son prix. Demandez-nous les possibilités d’accompagnement correspondant à votre projet.</p></article></div>
        <div class="col-lg-12"><article class="legal-card"><h2>Avant votre inscription</h2><p>Demandez le programme, le tarif total, les dates, le format et les conditions de report ou d’annulation. Une formation ne garantit ni emploi, ni titre reconnu, ni résultat financier. Consultez les <a href="./conditions-vente">conditions de vente</a>.</p></article></div>
    </div></div></section></main>
    @include('partials.store-footer')
    <script src="js/jquery-3.7.1.min.js"></script><script src="js/bootstrap-4.6.2.bundle.min.js"></script><script src="js/jquery.slicknav.js"></script><script src="js/bzzworld-products.js?v=20261108-world1"></script><script src="js/edigit-api.js?v=20260929-laravel1"></script><script src="js/bzzworld-store.js?v=1.7.7"></script><script src="js/main.js?v=1.7.7"></script>
    <script src="js/site-motion.js?v=20260928-security1" defer></script>
</body>
</html>
