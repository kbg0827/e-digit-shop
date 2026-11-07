<?php require_once __DIR__ . '/includes/seo.php'; ?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0"><meta http-equiv="X-UA-Compatible" content="ie=edge">
    <?php edigit_render_seo([
        'title' => 'Formations digitales RDC | E-Digit Shop',
        'description' => 'Découvrez les formations E-Digit Shop en RDC : produits Bzzworld, vente en ligne, business réseau et communication digitale.',
        'keywords' => 'formations digitales RDC, formation vente en ligne Kinshasa, formation Bzzworld, formation business RDC, E-Digit Shop',
        'path' => 'formations',
        'structuredData' => [
            edigit_breadcrumb_schema(['Accueil' => '/', 'Formations' => 'formations']),
            ['@context' => 'https://schema.org', '@type' => 'CollectionPage', 'name' => 'Formations E-Digit Shop', 'url' => edigit_url('formations')],
        ],
    ]); ?>
    <link rel="stylesheet" href="css/fonts-local.css?v=20260928-security1">
    <link rel="stylesheet" href="css/bootstrap-4.6.2.min.css" type="text/css"><link rel="stylesheet" href="css/font-awesome.min.css" type="text/css"><link rel="stylesheet" href="css/elegant-icons.css" type="text/css"><link rel="stylesheet" href="css/slicknav.min.css" type="text/css"><link rel="stylesheet" href="css/style.css?v=20261107-promotions2" type="text/css">
    <link rel="stylesheet" href="css/site-motion.css?v=20260924-motion1" type="text/css">
</head>
<body class="legal-page">
    <div id="preloder"><div class="loader"></div></div><div class="offcanvas-menu-overlay"></div><div class="offcanvas-menu-wrapper"><div class="offcanvas__close">+</div><ul class="offcanvas__widget"></ul><div class="offcanvas__logo"><a href="./index.php">E-Digit Shop</a></div><div id="mobile-menu-wrap"></div><div class="offcanvas__auth"></div></div>
    <header class="header"><div class="container-fluid"><div class="row"><div class="col-xl-3 col-lg-2"><div class="header__logo"><a href="./index.php"><img src="img/logo.png" alt="E-Digit Shop"></a></div></div><div class="col-xl-6 col-lg-7"><nav class="header__menu"><ul><li><a href="./index.php">Accueil</a></li><li><a href="./shop.php">Boutique</a></li><li class="active"><a href="./consultation.php">Formation &amp; Consultation</a></li><li><a href="./a-propos.php">À propos</a></li><li><a href="./contact.php">Contact</a></li></ul></nav></div><div class="col-lg-3"><div class="header__right"><div class="header__right__auth"></div><ul class="header__right__widget"></ul></div></div></div><div class="canvas__open"><i class="fa fa-bars"></i></div></div></header>
    <div class="breadcrumb-option"><div class="container"><div class="breadcrumb__links"><a href="./index.php"><i class="fa fa-home"></i> Accueil</a><span>Formations</span></div></div></div>
    <main><section class="legal-hero"><div class="container"><span class="consultation-kicker">Formations digitales</span><h1>Formations E-Digit Shop en RDC</h1><p>Choisissez une formation pour mieux comprendre les produits, vendre en ligne, structurer votre activité ou améliorer votre communication digitale.</p></div></section>
    <section class="legal-content spad"><div class="container"><div class="row">
        <div class="col-md-6"><article class="legal-card"><h2>Formation Produits Bzzworld</h2><p>Comprendre les familles de produits, les usages, les précautions et l’orientation responsable des clients.</p><a class="site-btn" href="./consultation.php#formation">Voir la formation</a></article></div>
        <div class="col-md-6"><article class="legal-card"><h2>Formation Vente en ligne</h2><p>Apprendre à vendre sur WhatsApp Business, Facebook, Instagram et TikTok avec une méthode simple.</p><a class="site-btn" href="./consultation.php#formation">Voir la formation</a></article></div>
        <div class="col-md-6"><article class="legal-card"><h2>Formation Business &amp; Réseau</h2><p>Structurer son activité, suivre les prospects et comprendre les conditions d’une vente en réseau. Aucun revenu ni commission n’est garanti. Les frais, obligations et conditions d’adhésion à un réseau doivent être remis séparément avant tout engagement.</p><a class="site-btn" href="./consultation.php#formation">Voir la formation</a></article></div>
        <div class="col-md-6"><article class="legal-card"><h2>Formation Communication Digitale</h2><p>Créer des contenus, organiser un calendrier et améliorer sa présence professionnelle en ligne.</p><a class="site-btn" href="./consultation.php#formation">Voir la formation</a></article></div>
        <div class="col-lg-12"><article class="legal-card"><h2>Avant votre inscription</h2><p>Demandez le programme, le tarif total, les dates, le format et les conditions de report ou d’annulation. Une formation ne garantit ni emploi, ni titre reconnu, ni résultat financier. Consultez les <a href="./conditions-vente.php">conditions de vente</a>.</p></article></div>
    </div></div></section></main>
    <footer class="footer"></footer><script src="js/jquery-3.7.1.min.js"></script><script src="js/bootstrap-4.6.2.bundle.min.js"></script><script src="js/jquery.slicknav.js"></script><script src="js/bzzworld-products.js?v=20261107-promotions2"></script><script src="js/edigit-api.js?v=20260928-security1"></script><script src="js/bzzworld-store.js?v=20261107-promotions2"></script><script src="js/main.js?v=20260928-security1"></script>
    <script src="js/site-motion.js?v=20260928-security1" defer></script>
</body>
</html>
