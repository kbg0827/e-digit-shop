<?php require_once __DIR__ . '/includes/seo.php'; ?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta http-equiv="X-UA-Compatible" content="ie=edge">
    <?php edigit_render_seo([
        'title' => 'À propos de E-Digit Shop | Boutique en ligne et formations en RDC',
        'description' => 'E-Digit Shop est une plateforme en ligne basée en RDC pour produits bien-être, formations digitales, livres, eBooks et consultations.',
        'keywords' => 'à propos E-Digit Shop, boutique en ligne RDC, formations digitales RDC, produits bien-être Kinshasa, accompagnement business RDC',
        'path' => 'a-propos',
        'structuredData' => [
            edigit_breadcrumb_schema(['Accueil' => '/', 'À propos' => 'a-propos']),
            [
                '@context' => 'https://schema.org',
                '@type' => 'AboutPage',
                'name' => 'À propos de E-Digit Shop',
                'url' => edigit_url('a-propos'),
                'isPartOf' => ['@id' => edigit_url('/') . '#website'],
            ],
        ],
    ]); ?>
    <link rel="stylesheet" href="css/fonts-local.css?v=20260928-security1">
    <link rel="stylesheet" href="css/bootstrap-4.6.2.min.css" type="text/css">
    <link rel="stylesheet" href="css/font-awesome.min.css" type="text/css">
    <link rel="stylesheet" href="css/elegant-icons.css" type="text/css">
    <link rel="stylesheet" href="css/slicknav.min.css" type="text/css">
    <link rel="stylesheet" href="css/style.css?v=20261107-promotions2" type="text/css">
    <link rel="stylesheet" href="css/site-motion.css?v=20260924-motion1" type="text/css">
</head>
<body class="legal-page">
    <div id="preloder"><div class="loader"></div></div>
    <div class="offcanvas-menu-overlay"></div><div class="offcanvas-menu-wrapper"><div class="offcanvas__close">+</div><ul class="offcanvas__widget"></ul><div class="offcanvas__logo"><a href="./index.php">E-Digit Shop</a></div><div id="mobile-menu-wrap"></div><div class="offcanvas__auth"></div></div>
    <header class="header"><div class="container-fluid"><div class="row"><div class="col-xl-3 col-lg-2"><div class="header__logo"><a href="./index.php"><img src="img/logo.png" alt="E-Digit Shop"></a></div></div><div class="col-xl-6 col-lg-7"><nav class="header__menu"><ul><li><a href="./index.php">Accueil</a></li><li><a href="./shop.php">Boutique</a></li><li><a href="./consultation.php">Formation &amp; Consultation</a></li><li class="active"><a href="./a-propos.php">À propos</a></li><li><a href="./contact.php">Contact</a></li></ul></nav></div><div class="col-lg-3"><div class="header__right"><div class="header__right__auth"></div><ul class="header__right__widget"></ul></div></div></div><div class="canvas__open"><i class="fa fa-bars"></i></div></div></header>
    <div class="breadcrumb-option"><div class="container"><div class="breadcrumb__links"><a href="./index.php"><i class="fa fa-home"></i> Accueil</a><span>À propos</span></div></div></div>
    <main>
        <section class="legal-hero"><div class="container"><span class="consultation-kicker">E-Digit Shop</span><h1>À propos de E-Digit Shop</h1><p>E-Digit Shop est une plateforme en ligne basée en RDC. Elle propose des produits bien-être, des formations digitales, des livres, des eBooks et des services de consultation pour accompagner les particuliers, entrepreneurs et porteurs de projets.</p></div></section>
        <section class="legal-content spad"><div class="container"><div class="row justify-content-center"><div class="col-lg-9">
            <article class="legal-card"><h2>Notre mission</h2><p>Rendre l’achat en ligne plus simple, clair et accompagné en RDC, avec des informations responsables, des prix vérifiables et un contact humain avant validation.</p></article>
            <article class="legal-card"><h2>Nos services</h2><p>Boutique en ligne, produits bien-être, formations digitales, livres et eBooks, consultations, orientation client et accompagnement business.</p></article>
            <article class="legal-card"><h2>Notre zone</h2><p>E-Digit Shop, nom commercial d’E-digit Distributions Inc. selon l’identité communiquée par l’exploitant, est basé Avenue de la Gombe N°03 bis, Commune de la Gombe, en face du Lycée français, Kinshasa, RDC. Les modalités de livraison sont confirmées selon le produit, la disponibilité et la commune.</p></article>
            <div class="legal-contact"><strong>Besoin d’aide ?</strong><a class="site-btn" href="./contact.php">Contacter E-Digit Shop</a></div>
        </div></div></div></section>
    </main>
    <footer class="footer"></footer>
    <script src="js/jquery-3.7.1.min.js"></script><script src="js/bootstrap-4.6.2.bundle.min.js"></script><script src="js/jquery.slicknav.js"></script><script src="js/bzzworld-products.js?v=20261107-promotions2"></script><script src="js/edigit-api.js?v=20260928-security1"></script><script src="js/bzzworld-store.js?v=20261107-promotions2"></script><script src="js/main.js?v=20260928-security1"></script>
    <script src="js/site-motion.js?v=20260928-security1" defer></script>
</body>
</html>
