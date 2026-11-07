<?php  ?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0"><meta http-equiv="X-UA-Compatible" content="ie=edge">
    <?php \App\Support\Seo::render([
        'title' => 'Consultation beauté et bien-être à Kinshasa | E-Digit Shop',
        'description' => 'Demandez une consultation beauté et des conseils sur les produits BZZWORLD à Kinshasa. Échangez sur vos besoins et les précautions avant votre achat.',
        'keywords' => 'consultation Kinshasa, orientation produits Bzzworld, conseils bien-être RDC, conseils business Kinshasa, Cabinet Conseil E-Aide',
        'path' => 'consultations',
        'structuredData' => [
            \App\Support\Seo::breadcrumb(['Accueil' => '/', 'Consultations' => 'consultations']),
            ['@context' => 'https://schema.org', '@type' => 'Service', 'name' => 'Consultations E-Digit Shop', 'provider' => ['@id' => \App\Support\Seo::url('/') . '#organization'], 'areaServed' => 'Kinshasa', 'url' => \App\Support\Seo::url('consultations')],
        ],
    ]); ?>
    <link rel="stylesheet" href="css/fonts-local.css?v=20260928-security1">
    <link rel="stylesheet" href="css/bootstrap-4.6.2.min.css" type="text/css"><link rel="stylesheet" href="css/font-awesome.min.css" type="text/css"><link rel="stylesheet" href="css/elegant-icons.css" type="text/css"><link rel="stylesheet" href="css/slicknav.min.css" type="text/css"><link rel="stylesheet" href="css/style.css?v=20261107-promotions2" type="text/css">
    <link rel="stylesheet" href="css/site-motion.css?v=20260924-motion1" type="text/css">
</head>
<body class="legal-page">
    <div id="preloder"><div class="loader"></div></div><div class="offcanvas-menu-overlay"></div><div class="offcanvas-menu-wrapper"><div class="offcanvas__close">+</div><ul class="offcanvas__widget"></ul><div class="offcanvas__logo"><a href="./">E-Digit Shop</a></div><div id="mobile-menu-wrap"></div><div class="offcanvas__auth"></div></div>
    <header class="header"><div class="container-fluid"><div class="row"><div class="col-xl-3 col-lg-2"><div class="header__logo"><a href="./"><img src="img/logo.png" alt="E-Digit Shop"></a></div></div><div class="col-xl-6 col-lg-7"><nav class="header__menu"><ul><li><a href="./">Accueil</a></li><li><a href="./boutique">Boutique</a></li><li class="active"><a href="./consultation">Formation &amp; Consultation</a></li><li><a href="./a-propos">À propos</a></li><li><a href="./contact">Contact</a></li></ul></nav></div><div class="col-lg-3"><div class="header__right"><div class="header__right__auth"></div><ul class="header__right__widget"></ul></div></div></div><div class="canvas__open"><i class="fa fa-bars"></i></div></div></header>
    <div class="breadcrumb-option"><div class="container"><div class="breadcrumb__links"><a href="./"><i class="fa fa-home"></i> Accueil</a><span>Consultations</span></div></div></div>
    <main><section class="legal-hero"><div class="container"><span class="consultation-kicker">Écoute - Orientation - Conseils</span><h1>Consultations beauté, bien-être et accompagnement à Kinshasa</h1><p>Recevez une orientation personnalisée selon votre besoin : bien-être, consommation responsable, vie familiale, business ou accompagnement personnel.</p></div></section>
    <section class="legal-content spad"><div class="container"><div class="row">
        <div class="col-md-6"><article class="legal-card"><h2>Conseils beauté et routine de soins</h2><p>Échangez avec notre équipe sur votre routine d’hygiène et vos critères de choix. Consultez les <a href="./categorie/beauty">produits de beauté et d’hygiène</a>, leurs ingrédients documentés et les précautions indiquées sur leur emballage.</p><h3>Bien-être et usage des produits</h3><p>Informations générales, précautions d’usage et suivi commercial après achat. Cet échange ne constitue ni un diagnostic, ni une prescription, ni un traitement. En cas de question de santé, consultez un professionnel qualifié.</p></article></div>
        <div class="col-md-6"><article class="legal-card"><h2>Cabinet Conseil E-Aide</h2><p>Accompagnement des personnes, familles, entrepreneurs et groupes à travers des échanges constructifs.</p></article></div>
        <div class="col-md-6"><article class="legal-card"><h2>Conseils Business</h2><p>Structuration d’activité, organisation des prospects, communication et orientation entrepreneuriale. Aucun revenu ou résultat commercial n’est garanti ; cet accompagnement ne remplace pas un conseil juridique ou financier réglementé.</p></article></div>
        <div class="col-md-6"><article class="legal-card"><h2>Vie familiale et conjugale</h2><p>Écoute, orientation et conseils pratiques dans un cadre respectueux et confidentiel.</p></article></div>
        <div class="col-lg-12 text-center"><a class="site-btn" href="./consultation#prendre-rendez-vous">Prendre rendez-vous</a></div>
    </div></div></section></main>
    <footer class="footer"></footer><script src="js/jquery-3.7.1.min.js"></script><script src="js/bootstrap-4.6.2.bundle.min.js"></script><script src="js/jquery.slicknav.js"></script><script src="js/bzzworld-products.js?v=20261107-promotions2"></script><script src="js/edigit-api.js?v=20260929-laravel1"></script><script src="js/bzzworld-store.js?v=20261107-promotions2"></script><script src="js/main.js?v=20260928-security1"></script>
    <script src="js/site-motion.js?v=20260928-security1" defer></script>
</body>
</html>
