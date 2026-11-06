<?php require_once __DIR__ . '/includes/seo.php'; ?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0"><meta http-equiv="X-UA-Compatible" content="ie=edge">
    <?php edigit_render_seo([
        'title' => '12 eBooks pour créateurs de contenu à 5 USD | E-Digit Shop',
        'description' => 'Découvrez 12 guides pratiques illustrés E-Digit Shop pour la création de contenu, les réseaux sociaux, la monétisation et le e-commerce, à 5 USD chacun.',
        'keywords' => 'ebooks créateur de contenu RDC, formation réseaux sociaux, community management, guide e-commerce, E-Digit Shop, ebook 5 USD',
        'path' => 'livres-ebooks',
        'structuredData' => [
            edigit_breadcrumb_schema(['Accueil' => '/', 'Livres et eBooks' => 'livres-ebooks']),
            ['@context' => 'https://schema.org', '@type' => 'CollectionPage', 'name' => 'Collection de 12 eBooks E-Digit Shop pour créateurs de contenu', 'url' => edigit_url('livres-ebooks')],
        ],
    ]); ?>
    <link rel="stylesheet" href="css/fonts-local.css?v=20260928-security1">
    <link rel="stylesheet" href="css/bootstrap-4.6.2.min.css" type="text/css"><link rel="stylesheet" href="css/font-awesome.min.css" type="text/css"><link rel="stylesheet" href="css/elegant-icons.css" type="text/css"><link rel="stylesheet" href="css/slicknav.min.css" type="text/css"><link rel="stylesheet" href="css/style.css?v=20261106-promotions1" type="text/css">
    <link rel="stylesheet" href="css/site-motion.css?v=20260924-motion1" type="text/css">
</head>
<body class="legal-page ebook-page">
    <div id="preloder"><div class="loader"></div></div><div class="offcanvas-menu-overlay"></div><div class="offcanvas-menu-wrapper"><div class="offcanvas__close">+</div><ul class="offcanvas__widget"></ul><div class="offcanvas__logo"><a href="./index.php">E-Digit Shop</a></div><div id="mobile-menu-wrap"></div><div class="offcanvas__auth"></div></div>
    <header class="header"><div class="container-fluid"><div class="row"><div class="col-xl-3 col-lg-2"><div class="header__logo"><a href="./index.php"><img src="img/logo.png" alt="E-Digit Shop"></a></div></div><div class="col-xl-6 col-lg-7"><nav class="header__menu"><ul><li><a href="./index.php">Accueil</a></li><li><a href="./shop.php">Boutique</a></li><li class="active"><a href="./consultation.php">Formation &amp; Consultation</a></li><li><a href="./a-propos.php">À propos</a></li><li><a href="./contact.php">Contact</a></li></ul></nav></div><div class="col-lg-3"><div class="header__right"><div class="header__right__auth"></div><ul class="header__right__widget"></ul></div></div></div><div class="canvas__open"><i class="fa fa-bars"></i></div></div></header>
    <div class="breadcrumb-option"><div class="container"><div class="breadcrumb__links"><a href="./index.php"><i class="fa fa-home"></i> Accueil</a><span>Livres et eBooks</span></div></div></div>
    <main>
        <section class="legal-hero ebook-hero">
            <div class="container">
                <span class="consultation-kicker">Collection numérique E-Digit</span>
                <h1>12 guides pratiques pour créer, publier et vendre en ligne</h1>
                <p>Une collection illustrée pensée pour les créateurs de contenu, community managers et entrepreneurs. Chaque ebook est proposé à <strong>5 USD</strong>.</p>
                <div class="ebook-hero-meta" aria-label="Informations sur la collection">
                    <span><i class="fa fa-book"></i> 12 modules</span>
                    <span><i class="fa fa-file-pdf-o"></i> Format numérique</span>
                    <strong><i class="fa fa-tag"></i> 5 USD par ebook</strong>
                </div>
            </div>
        </section>
        <section class="bzz-ebook-catalog spad" aria-labelledby="ebook-catalog-title">
            <div class="container">
                <div class="bzz-section-heading bzz-section-heading--center">
                    <span>Guides pratiques illustrés</span>
                    <h2 id="ebook-catalog-title">Choisissez votre ebook</h2>
                    <p id="bzz-ebook-count">12 ebooks disponibles · 5 USD l’unité</p>
                </div>
                <div class="row bzz-ebook-grid" id="bzz-ebook-grid" aria-live="polite">
                    <div class="col-12"><div class="bzz-empty">Chargement de la collection...</div></div>
                </div>
                <div class="ebook-delivery-note">
                    <i class="fa fa-download" aria-hidden="true"></i>
                    <div><strong>Livraison numérique après validation</strong><p>Ajoutez les ebooks au panier. E-Digit Shop confirme ensuite le paiement et le mode de remise des fichiers.</p></div>
                </div>
            </div>
        </section>
    </main>
    <footer class="footer"></footer><script src="js/jquery-3.7.1.min.js"></script><script src="js/bootstrap-4.6.2.bundle.min.js"></script><script src="js/jquery.slicknav.js"></script><script src="js/bzzworld-products.js?v=20261106-promotions1"></script><script src="js/edigit-api.js?v=20260928-security1"></script><script src="js/bzzworld-store.js?v=20261106-promotions1"></script><script src="js/main.js?v=20260928-security1"></script>
    <script src="js/site-motion.js?v=20260928-security1" defer></script>
</body>
</html>
